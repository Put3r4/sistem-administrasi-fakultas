<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Enums\TipeKolom;
use App\Models\AnggotaKelompok;
use App\Models\AuditLog;
use App\Models\CutiMahasiswa;
use App\Models\FiturProdi;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Ormawa;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\BerkasDiunggahUlang;
use App\Notifications\NotifikasiTurnitinMahasiswa;
use App\Notifications\PengajuanDiajukan;
use App\Notifications\PengajuanDibatalkan;
use App\Support\DaftarDosenPilihan;
use App\Support\LencanaMenu;
use App\Support\NotifikasiAdministrasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanService
{
    public function __construct(
        protected NormalisasiService $normalisasiService
    ) {}

    /**
     * Simpan formulir pengajuan sebagai Draf (tanpa mengalokasikan nomor tiket).
     */
    public function simpanDraf(User $pemohon, Layanan $layanan, array $dataForm, ?Pengajuan $pengajuan = null): Pengajuan
    {
        if (! $pemohon->aksesAktif()) {
            throw ValidationException::withMessages([
                'pemohon' => 'Akun Anda tidak memiliki akses aktif untuk mengajukan permohonan layanan.',
            ]);
        }

        if (! $layanan->aktif) {
            throw ValidationException::withMessages([
                'layanan' => 'Layanan ini sedang dinonaktifkan atau ditutup untuk permohonan baru.',
            ]);
        }

        $sebagaiDosen = $this->sedangSebagaiDosen($pemohon);
        $this->validasiAksesLayananDosen($pemohon, $layanan, $sebagaiDosen);

        if ($sebagaiDosen && $layanan->kode === '05_kunjungan_industri') {
            $dataForm['atas_nama'] = 'Program Studi';
        }

        $periode = PeriodeAkademik::aktif();

        if ($layanan->butuh_periode && ! $layanan->apakahTerbuka($periode)) {
            throw ValidationException::withMessages([
                'layanan' => 'Layanan ini sedang berada di luar rentang jadwal operasional periode akademik aktif.',
            ]);
        }

        if (($layanan->kode === '08' || $layanan->slug === 'magang-mbkm') && ($pengajuan === null || $pengajuan->status === StatusPengajuan::Draf)) {
            $prodiMahasiswaId = $pemohon->profilMahasiswa?->prodi_id;
            if (! FiturProdi::aktifUntukProdi($prodiMahasiswaId, FiturProdi::FITUR_SEMINAR_MAGANG)) {
                throw ValidationException::withMessages([
                    'layanan' => 'Layanan Magang / Seminar Magang sedang dinonaktifkan untuk program studi Anda.',
                ]);
            }
        }

        if ($layanan->kode === '10' || $layanan->slug === 'cuti-akademik') {
            if ($pengajuan === null) {
                $kuotaCuti = $this->ringkasanKuotaCuti($pemohon, $layanan);
                if ($kuotaCuti['habis']) {
                    throw ValidationException::withMessages([
                        'durasi_semester' => "Akumulasi cuti akademik maksimal adalah {$kuotaCuti['batas_maksimal']} semester. Kuota cuti Anda telah habis.",
                    ]);
                }
            }

            if (trim((string) ($dataForm['durasi_semester'] ?? '')) === '') {
                $dataForm['durasi_semester'] = '1 Semester';
            }

            if (array_key_exists('tahun_akademik_mulai', $dataForm) && trim((string) $dataForm['tahun_akademik_mulai']) !== '') {
                $tahunNormalized = $this->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_mulai']);
                if ($tahunNormalized !== null) {
                    $dataForm['tahun_akademik_mulai'] = $tahunNormalized;
                }
            }
        }

        if ($layanan->kode === '11' || $layanan->slug === 'aktif-kuliah-kembali') {
            if (array_key_exists('tahun_akademik_aktif', $dataForm) && trim((string) $dataForm['tahun_akademik_aktif']) !== '') {
                $tahunNormalized = $this->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_aktif']);
                if ($tahunNormalized !== null) {
                    $dataForm['tahun_akademik_aktif'] = $tahunNormalized;
                }
            }
        }

        if ($layanan->kode === '12' || $layanan->slug === 'pindah-universitas') {
            if (array_key_exists('tahun_akademik_pindah', $dataForm) && trim((string) $dataForm['tahun_akademik_pindah']) !== '') {
                $tahunNormalized = $this->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_pindah']);
                if ($tahunNormalized !== null) {
                    $dataForm['tahun_akademik_pindah'] = $tahunNormalized;
                }
            }
        }

        if ($layanan->kode === '13' || $layanan->slug === 'cek-turnitin') {
            $dataForm['pengajuan_ke'] = $this->hitungPemeriksaanTurnitinKe($pemohon, $layanan, $pengajuan);
            if ($pengajuan?->pengajuan_sebelumnya_id) {
                $dataForm['pengajuan_sebelumnya_id'] = $pengajuan->pengajuan_sebelumnya_id;
            } else {
                unset($dataForm['pengajuan_sebelumnya_id']);
            }
        }

        if ($this->adalahLayananRemedial($layanan)) {
            $dataForm = $this->sinkronisasiTotalSksDrafRemedial($dataForm);
        }

        $galatIpk = $this->validasiIpkTerisi($layanan, $dataForm);
        if ($galatIpk !== []) {
            throw ValidationException::withMessages($galatIpk);
        }

        if ($pengajuan) {
            if ($pengajuan->user_id !== $pemohon->id) {
                abort(403, 'Anda tidak memiliki hak untuk mengubah draf pengajuan ini.');
            }

            if (! in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan yang sudah diproses tidak dapat disimpan ulang sebagai draf.',
                ]);
            }

            $currentSnapshot = $pengajuan->snapshot_data ?? [];
            $dataFormSebelumnya = is_array($currentSnapshot['data_form'] ?? null) ? $currentSnapshot['data_form'] : [];
            $dataFormBaru = array_merge($dataFormSebelumnya, $dataForm);

            if ($layanan->kode === '15_16' || $layanan->slug === 'yudisium') {
                $pengajuan->loadMissing('yudisium');
                $yudisium = $pengajuan->yudisium;
                if ($yudisium) {
                    $tahapYud = $yudisium->tahap instanceof TahapYudisium
                        ? $yudisium->tahap->value
                        : (string) ($yudisium->tahap ?? TahapYudisium::Persiapan->value);
                    $terkunciAkademik = in_array($tahapYud, [
                        TahapYudisium::VerifikasiPa->value,
                        TahapYudisium::MenungguKaprodi->value,
                        TahapYudisium::SiapDiajukan->value,
                    ], true) || $yudisium->status_pa === 'Disetujui';

                    if ($terkunciAkademik) {
                        foreach ([
                            'judul_skripsi' => $yudisium->judul_skripsi_id,
                            'judul_skripsi_en' => $yudisium->judul_skripsi_en,
                            'nilai_ta' => $yudisium->nilai_ta,
                            'ukuran_toga' => $yudisium->ukuran_toga,
                        ] as $kolom => $nilaiYudisium) {
                            if (filled($nilaiYudisium)) {
                                $dataFormBaru[$kolom] = $nilaiYudisium;
                            } elseif (filled($dataFormSebelumnya[$kolom] ?? null)) {
                                $dataFormBaru[$kolom] = $dataFormSebelumnya[$kolom];
                            }
                        }

                        foreach (['dosen_pa_id', 'pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama'] as $kolomTerkunci) {
                            if (filled($dataFormSebelumnya[$kolomTerkunci] ?? null)) {
                                $dataFormBaru[$kolomTerkunci] = $dataFormSebelumnya[$kolomTerkunci];
                            }
                        }
                    }
                }
            }

            $currentSnapshot['data_form'] = $dataFormBaru;
            if ($this->adalahLayananRemedial($layanan)) {
                $currentSnapshot['data_form'] = $this->sinkronisasiTotalSksDrafRemedial($currentSnapshot['data_form']);
            }
            if (($layanan->kode === '13' || $layanan->slug === 'cek-turnitin') && empty($pengajuan->pengajuan_sebelumnya_id)) {
                unset($currentSnapshot['data_form']['pengajuan_sebelumnya_id']);
            }
            $currentSnapshot['is_draf'] = true;
            $currentSnapshot['diperbarui_pada'] = now()->toIso8601String();

            $pengajuan->snapshot_data = $currentSnapshot;
            $pengajuan->save();

            return $pengajuan;
        }

        // Buat pengajuan draf baru
        return Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $layanan->id,
            'periode_id' => $periode?->id,
            'status' => StatusPengajuan::Draf,
            'nomor_tiket' => null,
            'langkah_saat_ini' => 'form',
            'snapshot_data' => [
                'data_form' => $dataForm,
                'is_draf' => true,
                'disimpan_pada' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * Validasi kolom IPK numerik yang sudah terisi (dipakai pada simpan draf dan pratinjau PDF).
     *
     * @param  array<string, mixed>  $dataForm
     * @return array<string, string>
     */
    public function validasiIpkTerisi(Layanan $layanan, array $dataForm): array
    {
        $layanan->loadMissing('kolom');
        $errors = [];

        foreach ($layanan->kolom as $kolom) {
            if (! $kolom->apakahKolomIpk()) {
                continue;
            }

            $field = $kolom->nama_kolom;
            if (! array_key_exists($field, $dataForm) || ! $kolom->apakahAktif($dataForm)) {
                continue;
            }

            $pesan = $kolom->pesanGalatAturan($dataForm[$field]);
            if ($pesan !== null) {
                $errors[$field] = $pesan;
            }
        }

        return $errors;
    }

    /**
     * Ajukan permohonan resmi dalam transaksi basis data:
     * Validasi kolom & berkas wajib, alokasi nomor tiket atomik, bekukan snapshot,
     * inisialisasi status persyaratan, catat linimasa & audit_log, serta kirim notifikasi lonceng.
     */
    public function ajukan(Pengajuan $pengajuan, array $dataFormTambahan = []): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $dataFormTambahan) {
            if (! in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$pengajuan->status->value}' tidak dapat diserahkan ulang.",
                ]);
            }

            // Yudisium: wajib SiapDiajukan (setelah PA menyetujui Surat Persetujuan Yudisium) sebelum ajukan ke Fakultas.
            // Pengecualian: kirim ulang setelah Perlu Revisi / Ditolak oleh Fakultas.
            if ($pengajuan->layanan?->kode === '15_16') {
                $pengajuan->loadMissing(['yudisium', 'layanan']);
                $tahapMentah = $pengajuan->yudisium?->tahap ?? TahapYudisium::Persiapan;
                $tahapYudisium = $tahapMentah instanceof TahapYudisium
                    ? $tahapMentah->value
                    : (string) $tahapMentah;
                $kirimUlangFakultas = in_array($pengajuan->status, [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);
                $sedangDikembalikanKeProdi = in_array($tahapYudisium, [
                    TahapYudisium::VerifikasiPa->value,
                    TahapYudisium::MenungguKaprodi->value,
                    TahapYudisium::RevisiMahasiswa->value,
                ], true);

                if ((! $kirimUlangFakultas && $tahapYudisium !== TahapYudisium::SiapDiajukan->value) || ($kirimUlangFakultas && $sedangDikembalikanKeProdi)) {
                    $pesan = match ($tahapYudisium) {
                        TahapYudisium::Persiapan->value => 'Kirim data yudisium ke Dosen PA lewat menu Pendaftaran Yudisium. Setelah PA dan Kaprodi menyetujui, Surat Persetujuan Yudisium otomatis masuk ke berkas persyaratan.',
                        TahapYudisium::VerifikasiPa->value => 'Pengajuan yudisium sedang menunggu checklist Surat Persetujuan Yudisium Dosen PA. Ajukan ke Fakultas setelah PA dan Kaprodi menyetujui.',
                        TahapYudisium::MenungguKaprodi->value => 'Pengajuan yudisium sedang menunggu verifikasi dan pengesahan Ketua Program Studi (Kaprodi).',
                        TahapYudisium::RevisiMahasiswa->value => 'Perbaiki data yudisium sesuai catatan Dosen PA atau Kaprodi, lalu kirim ulang ke Dosen PA sebelum unggah berkas fakultas.',
                        default => 'Pengajuan yudisium wajib disetujui Dosen PA dan Kaprodi (Surat Persetujuan Yudisium) sebelum diajukan ke Fakultas.',
                    };
                    throw ValidationException::withMessages(['tahap_yudisium' => $pesan]);
                }
            }

            $statusAwal = $pengajuan->status;
            $adalahKirimUlangRevisi = in_array($statusAwal, [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true);

            $pengajuan->load(['user.profilMahasiswa.prodi', 'user.profilDosen.prodi', 'layanan.kolom', 'layanan.persyaratan', 'berkas']);

            $pemohon = $pengajuan->user;
            $layanan = $pengajuan->layanan;

            if (! $pemohon || ! $pemohon->aksesAktif()) {
                throw ValidationException::withMessages([
                    'pemohon' => 'Akun Anda tidak aktif atau sedang dalam peninjauan verifikasi.',
                ]);
            }

            if (! $layanan || ! $layanan->aktif) {
                throw ValidationException::withMessages([
                    'layanan' => 'Layanan ini sedang ditutup dan tidak menerima pengajuan baru.',
                ]);
            }

            if (($layanan->kode === '08' || $layanan->slug === 'magang-mbkm') && $statusAwal === StatusPengajuan::Draf) {
                $prodiMahasiswaId = $pemohon->profilMahasiswa?->prodi_id;
                if (! FiturProdi::aktifUntukProdi($prodiMahasiswaId, FiturProdi::FITUR_SEMINAR_MAGANG)) {
                    throw ValidationException::withMessages([
                        'layanan' => 'Layanan Magang / Seminar Magang sedang dinonaktifkan untuk program studi Anda.',
                    ]);
                }
            }

            $sebagaiDosen = $this->sedangSebagaiDosen($pemohon);
            $this->validasiAksesLayananDosen($pemohon, $layanan, $sebagaiDosen);

            $periodePeriksa = $pengajuan->periode ?? PeriodeAkademik::aktif();
            if ($layanan->butuh_periode && ! $layanan->apakahTerbuka($periodePeriksa)) {
                throw ValidationException::withMessages([
                    'layanan' => 'Layanan ini sedang di luar rentang jadwal operasional yang ditentukan fakultas.',
                ]);
            }

            // Gabungkan data form yang tersimpan di draf dengan isian tambahan saat submit
            $draftDataForm = $pengajuan->snapshot_data['data_form'] ?? [];
            $dataForm = array_merge($draftDataForm, $dataFormTambahan);

            if (in_array($layanan->kode, ['05_data_penelitian', '05_kunjungan_industri', '05_rekomendasi_prodi'], true) && empty($dataForm['atas_nama'])) {
                $dataForm['atas_nama'] = ($sebagaiDosen && $layanan->kode === '05_kunjungan_industri')
                    ? 'Program Studi'
                    : 'Perorangan';
            }

            if ($layanan->kode === '10' || $layanan->slug === 'cuti-akademik') {
                if (trim((string) ($dataForm['durasi_semester'] ?? '')) === '') {
                    $dataForm['durasi_semester'] = '1 Semester';
                }

                if (array_key_exists('tahun_akademik_mulai', $dataForm) && trim((string) $dataForm['tahun_akademik_mulai']) !== '') {
                    $tahunNormalized = $this->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_mulai']);
                    if ($tahunNormalized !== null) {
                        $dataForm['tahun_akademik_mulai'] = $tahunNormalized;
                    }
                }
            }

            if ($layanan->kode === '11' || $layanan->slug === 'aktif-kuliah-kembali') {
                if (array_key_exists('tahun_akademik_aktif', $dataForm) && trim((string) $dataForm['tahun_akademik_aktif']) !== '') {
                    $tahunNormalized = $this->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_aktif']);
                    if ($tahunNormalized !== null) {
                        $dataForm['tahun_akademik_aktif'] = $tahunNormalized;
                    }
                }
            }

            // Normalisasi, sinkronisasi total_sks, dan validasi rincian MK remedial sebelum validasi kolom
            $galatRemedial = [];
            if ($this->adalahLayananRemedial($layanan)) {
                $hasilRemedial = $this->prosesDanValidasiRemedial($dataForm);
                $dataForm = $hasilRemedial['dataForm'];
                $galatRemedial = $hasilRemedial['errors'];
            }

            if ($layanan->kode === '12' || $layanan->slug === 'pindah-universitas') {
                if (array_key_exists('tahun_akademik_pindah', $dataForm) && trim((string) $dataForm['tahun_akademik_pindah']) !== '') {
                    $tahunNormalized = $this->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_pindah']);
                    if ($tahunNormalized !== null) {
                        $dataForm['tahun_akademik_pindah'] = $tahunNormalized;
                    }
                }
            }

            if ($layanan->kode === '13' || $layanan->slug === 'cek-turnitin') {
                $dataForm['pengajuan_ke'] = $this->hitungPemeriksaanTurnitinKe($pemohon, $layanan, $pengajuan);
                if ($pengajuan->pengajuan_sebelumnya_id) {
                    $dataForm['pengajuan_sebelumnya_id'] = $pengajuan->pengajuan_sebelumnya_id;
                } else {
                    unset($dataForm['pengajuan_sebelumnya_id']);
                }
            }

            $dosenPaRelasiYudisium = null;
            if ($layanan->kode === '15_16' || $layanan->slug === 'yudisium') {
                $dosenPaRelasiYudisium = app(RelasiAkademikService::class)->dosenPaAktifMahasiswa($pemohon);
                if ($dosenPaRelasiYudisium) {
                    $dataForm['dosen_pa_id'] = $dosenPaRelasiYudisium->id;
                }

                $pengajuan->loadMissing('yudisium');
                if ($pengajuan->yudisium) {
                    $tahapYud = $pengajuan->yudisium->tahap instanceof TahapYudisium
                        ? $pengajuan->yudisium->tahap->value
                        : (string) ($pengajuan->yudisium->tahap ?? TahapYudisium::Persiapan->value);
                    $terkunciPaKaprodi = $tahapYud === TahapYudisium::SiapDiajukan->value
                        || $pengajuan->yudisium->status_pa === 'Disetujui';

                    if ($terkunciPaKaprodi) {
                        $dataFormTersimpan = is_array($pengajuan->snapshot_data['data_form'] ?? null)
                            ? $pengajuan->snapshot_data['data_form']
                            : [];

                        foreach ([
                            'judul_skripsi' => $pengajuan->yudisium->judul_skripsi_id,
                            'judul_skripsi_en' => $pengajuan->yudisium->judul_skripsi_en,
                            'nilai_ta' => $pengajuan->yudisium->nilai_ta,
                            'ukuran_toga' => $pengajuan->yudisium->ukuran_toga,
                        ] as $kolom => $nilaiYudisium) {
                            if (filled($nilaiYudisium)) {
                                $dataForm[$kolom] = $nilaiYudisium;
                            } elseif (filled($dataFormTersimpan[$kolom] ?? null)) {
                                $dataForm[$kolom] = $dataFormTersimpan[$kolom];
                            }
                        }

                        foreach (['pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama'] as $kolomDosen) {
                            if (filled($dataFormTersimpan[$kolomDosen] ?? null)) {
                                $dataForm[$kolomDosen] = $dataFormTersimpan[$kolomDosen];
                            }
                        }
                    } else {
                        $dataForm['judul_skripsi'] = filled($dataForm['judul_skripsi'] ?? null)
                            ? $dataForm['judul_skripsi']
                            : ($pengajuan->yudisium->judul_skripsi_id ?? null);
                        $dataForm['judul_skripsi_en'] = filled($dataForm['judul_skripsi_en'] ?? null)
                            ? $dataForm['judul_skripsi_en']
                            : ($pengajuan->yudisium->judul_skripsi_en ?? null);
                        $dataForm['nilai_ta'] = filled($dataForm['nilai_ta'] ?? null)
                            ? $dataForm['nilai_ta']
                            : ($pengajuan->yudisium->nilai_ta ?? null);
                        $dataForm['ukuran_toga'] = filled($dataForm['ukuran_toga'] ?? null)
                            ? $dataForm['ukuran_toga']
                            : ($pengajuan->yudisium->ukuran_toga ?? null);
                    }
                }
            }

            $errors = [];

            // Validasi Rentang Tanggal Mulai dan Selesai secara umum
            $dtMulai = null;
            $dtSelesai = null;
            if (! empty($dataForm['tanggal_mulai'])) {
                try {
                    $dtMulai = Carbon::parse($dataForm['tanggal_mulai']);
                } catch (\Throwable) {
                    $errors['tanggal_mulai'] = 'Format tanggal mulai tidak valid.';
                }
            }
            if (! empty($dataForm['tanggal_selesai'])) {
                try {
                    $dtSelesai = Carbon::parse($dataForm['tanggal_selesai']);
                } catch (\Throwable) {
                    $errors['tanggal_selesai'] = 'Format tanggal selesai tidak valid.';
                }
            }
            if ($dtMulai !== null && $dtSelesai !== null && $dtSelesai->lt($dtMulai)) {
                $errors['tanggal_selesai'] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            }

            // Validasi jam mulai dan selesai (format 24 jam) serta urutannya pada kegiatan satu hari
            $menitJam = [];
            foreach (['waktu_mulai' => 'Jam mulai', 'waktu_selesai' => 'Jam selesai'] as $kunciJam => $labelJam) {
                $nilaiJam = trim((string) ($dataForm[$kunciJam] ?? ''));
                if ($nilaiJam === '') {
                    continue;
                }

                if (! preg_match('/^([01]?\d|2[0-3])[.:]([0-5]\d)$/', $nilaiJam, $cocokJam)) {
                    $errors[$kunciJam] = "{$labelJam} harus berformat 24 jam (HH.MM), contoh 08.30.";

                    continue;
                }

                $dataForm[$kunciJam] = sprintf('%02d.%s', (int) $cocokJam[1], $cocokJam[2]);
                $menitJam[$kunciJam] = ((int) $cocokJam[1] * 60) + (int) $cocokJam[2];
            }

            if (
                isset($menitJam['waktu_mulai'], $menitJam['waktu_selesai'])
                && $menitJam['waktu_selesai'] <= $menitJam['waktu_mulai']
                && $dtMulai !== null
                && $dtSelesai !== null
                && $dtMulai->isSameDay($dtSelesai)
            ) {
                $errors['waktu_selesai'] = 'Jam selesai harus lebih akhir dari jam mulai pada hari yang sama.';
            }

            // 1. Validasi Kolom Layanan Dinamis
            foreach ($layanan->kolom as $kolom) {
                if (! $kolom->apakahAktif($dataForm)) {
                    continue;
                }

                $field = $kolom->nama_kolom;
                $val = $dataForm[$field] ?? null;

                // Tangani kolom otomatis_dari_akun
                if ($kolom->tipe_kolom === TipeKolom::OtomatisDariAkun) {
                    $val = match ($field) {
                        'nama' => ($sebagaiDosen && $pemohon->profilDosen)
                            ? ($pemohon->name.($pemohon->profilDosen->gelar ? ', '.$pemohon->profilDosen->gelar : ''))
                            : ($pemohon->profilDosen && ! $pemohon->profilMahasiswa
                                ? ($pemohon->name.($pemohon->profilDosen->gelar ? ', '.$pemohon->profilDosen->gelar : ''))
                                : $pemohon->name),
                        'nim' => $sebagaiDosen
                            ? ($pemohon->profilDosen?->nidn ?? '')
                            : ($pemohon->profilMahasiswa?->nim ?? $pemohon->profilDosen?->nidn ?? ''),
                        'nidn' => $pemohon->profilDosen?->nidn ?? '',
                        'prodi' => $sebagaiDosen
                            ? ($pemohon->profilDosen?->prodi?->nama ?? '')
                            : ($pemohon->profilMahasiswa?->prodi?->nama ?? $pemohon->profilDosen?->prodi?->nama ?? ''),
                        'semester' => (string) ($pemohon->profilMahasiswa?->semester_berjalan ?? 1),
                        'tahun_akademik' => $this->normalisasiService->formatTahunAkademik(),
                        'tempat_lahir' => $pemohon->profilMahasiswa?->tempat_lahir ?? '',
                        'tanggal_lahir' => $pemohon->profilMahasiswa?->tanggal_lahir?->format('d/m/Y') ?? '',
                        'no_hp', 'kontak', 'no_wa' => $sebagaiDosen
                            ? ($pemohon->profilDosen?->no_wa ?? '')
                            : ($pemohon->profilMahasiswa?->no_hp ?? $pemohon->profilMahasiswa?->no_wa ?? $pemohon->profilDosen?->no_wa ?? ''),
                        default => $val ?? '',
                    };
                    $dataForm[$field] = $val;
                }

                // Rentang tanggal disimpan pada dua isian ({nama}_mulai dan {nama}_selesai)
                if ($kolom->tipe_kolom === TipeKolom::RentangTanggal) {
                    $mulai = $dataForm[$field.'_mulai'] ?? $dataForm['tanggal_mulai'] ?? null;
                    $selesai = $dataForm[$field.'_selesai'] ?? $dataForm['tanggal_selesai'] ?? null;

                    if ($kolom->wajib && (! $mulai || ! $selesai)) {
                        $errors[$field] = "Tanggal mulai dan selesai untuk '{$kolom->label}' wajib diisi.";
                    } elseif ($mulai && $selesai && Carbon::parse($selesai)->lt(Carbon::parse($mulai))) {
                        $errors[$field] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                    }

                    continue;
                }

                // Cek kewajiban kolom
                if ($kolom->wajib && (is_null($val) || $val === '')) {
                    $errors[$field] = $kolom->tipe_kolom === TipeKolom::OtomatisDariAkun
                        ? "{$kolom->label} belum terisi pada profil akun Anda. Lengkapi profil Anda terlebih dahulu."
                        : "{$kolom->label} wajib diisi.";

                    continue;
                }

                if (! is_null($val) && $val !== '') {
                    if ($kolom->tipe_kolom === TipeKolom::PilihDosen && ! DaftarDosenPilihan::adalahDosenAktif($val)) {
                        $errors[$field] = "{$kolom->label} harus dipilih dari dosen aktif.";

                        continue;
                    }

                    // Validasi isian terhadap aturan kolom (tipe, panjang, rentang angka, tanggal, pilihan)
                    // Izinkan nilai_ta lama (skala angka) yang sudah disetujui PA/Kaprodi sebelum migrasi dropdown mutu.
                    $adalahNilaiTaLamaTerkunci = ($layanan->kode === '15_16' || $layanan->slug === 'yudisium')
                        && $field === 'nilai_ta'
                        && $pengajuan->yudisium !== null
                        && ($pengajuan->yudisium->status_pa === 'Disetujui' || $pengajuan->yudisium->status_kaprodi === 'Disetujui')
                        && (string) $val === (string) ($pengajuan->yudisium->nilai_ta ?? '')
                        && PendaftaranYudisium::konversiNilaiTaAngka($val) !== null;

                    $pesanAturan = ($kolom->tipe_kolom === TipeKolom::OtomatisDariAkun || $adalahNilaiTaLamaTerkunci)
                        ? null
                        : $kolom->pesanGalatAturan($val);
                    if ($pesanAturan !== null) {
                        $errors[$field] = $pesanAturan;
                    }

                    if ($kolom->tipe_kolom === TipeKolom::AnggotaKelompok) {
                        $anggotaList = is_array($val) ? $val : json_decode((string) $val, true);
                        if (! is_array($anggotaList)) {
                            $errors[$field] = 'Daftar anggota kelompok wajib diisi.';
                        } else {
                            try {
                                AnggotaKelompok::validasiBatasDanKeunikan($layanan, $anggotaList);
                            } catch (\DomainException $e) {
                                $errors[$field] = $e->getMessage();
                            }
                        }
                    }
                }
            }

            // Validasi khusus pengajuan bertipe Kelompok
            if (($dataForm['jenis_pengajuan'] ?? '') === 'Kelompok') {
                $anggotaList = $dataForm['anggota_kelompok'] ?? null;
                if (empty($anggotaList) || ! is_array($anggotaList)) {
                    $errors['anggota_kelompok'] = 'Daftar anggota kelompok wajib diisi untuk pengajuan kelompok.';
                } else {
                    try {
                        AnggotaKelompok::validasiBatasDanKeunikan($layanan, $anggotaList);
                    } catch (\DomainException $e) {
                        $errors['anggota_kelompok'] = $e->getMessage();
                    }

                    $jumlahAnggotaDiisi = $dataForm['jumlah_anggota'] ?? null;
                    if (! isset($errors['jumlah_anggota']) && ! is_null($jumlahAnggotaDiisi) && $jumlahAnggotaDiisi !== '' && (int) $jumlahAnggotaDiisi !== count($anggotaList)) {
                        $errors['jumlah_anggota'] = 'Jumlah anggota tim ('.$jumlahAnggotaDiisi.') harus sama dengan jumlah anggota yang didaftarkan ('.count($anggotaList).' orang).';
                    }
                }
            }

            // Validasi khusus atas_nama untuk layanan kartu mandiri 05_*
            $layananAtasNamaProdi = in_array($layanan->kode, ['05_data_penelitian', '05_kunjungan_industri', '05_rekomendasi_prodi'], true);
            if ($layananAtasNamaProdi) {
                $defaultAtasNama = ($sebagaiDosen && $layanan->kode === '05_kunjungan_industri') ? 'Program Studi' : 'Perorangan';
                $dataForm['atas_nama'] = trim((string) ($dataForm['atas_nama'] ?? $defaultAtasNama));

                if ($layanan->kode === '05_data_penelitian') {
                    if ($dataForm['atas_nama'] !== 'Perorangan') {
                        $errors['atas_nama'] = 'Layanan Surat Permohonan Data Penelitian hanya dapat diajukan secara perorangan oleh mahasiswa.';
                    }
                } elseif ($sebagaiDosen && $layanan->kode === '05_kunjungan_industri' && $dataForm['atas_nama'] !== 'Program Studi') {
                    $errors['atas_nama'] = 'Pengajuan Surat Izin Kunjungan Industri / Lapangan oleh pimpinan program studi wajib atas nama Program Studi.';
                } elseif ($dataForm['atas_nama'] === 'Program Studi') {
                    if (! $pemohon->punyaPeran(PeranKode::Dosen)) {
                        $errors['atas_nama'] = 'Pengajuan atas nama Program Studi hanya dapat dilakukan oleh Ketua Program Studi atau Sekretaris Program Studi.';
                    } else {
                        $jabatanProdi = $pemohon->jabatanPimpinanProdiAktif();

                        if (! $jabatanProdi || empty($jabatanProdi->prodi_id)) {
                            $errors['atas_nama'] = 'Pengajuan atas nama Program Studi hanya dapat dilakukan oleh Ketua Program Studi atau Sekretaris Program Studi yang sedang menjabat.';
                        } else {
                            $jenisJabatan = $jabatanProdi->jenis instanceof JenisJabatan ? $jabatanProdi->jenis : JenisJabatan::from((string) $jabatanProdi->jenis);
                            $namaPengaju = $pemohon->profilDosen ? ($pemohon->name.($pemohon->profilDosen->gelar ? ', '.$pemohon->profilDosen->gelar : '')) : $pemohon->name;

                            $dataForm['nama_program_studi'] = $jabatanProdi->prodi?->nama ?? $pemohon->profilDosen?->prodi?->nama ?? '';
                            $dataForm['jabatan_pengaju'] = $jenisJabatan->label();
                            $dataForm['nama_pengaju'] = $namaPengaju;
                            $dataForm['nidn_pengaju'] = $pemohon->profilDosen?->nidn ?? '';
                            $dataForm['prodi_id_pengaju'] = $jabatanProdi->prodi_id;
                        }
                    }
                } elseif ($dataForm['atas_nama'] !== 'Perorangan') {
                    $errors['atas_nama'] = 'Pilihan atas nama tidak valid.';
                }
            }

            // Validasi Ormawa terverifikasi untuk pengajuan atas nama Ormawa (Gedung dll.)
            if (! empty($dataForm['ormawa_id'])) {
                $ormawaTerpilih = Ormawa::query()
                    ->terverifikasiUntukPilihan()
                    ->whereKey((int) $dataForm['ormawa_id'])
                    ->first();

                if (! $ormawaTerpilih) {
                    $errors['ormawa_id'] = 'Organisasi mahasiswa yang dipilih belum terverifikasi atau SK kepengurusannya belum sah.';
                } else {
                    $dataForm['nama_ormawa'] = $ormawaTerpilih->nama;
                }
            } elseif (($dataForm['jenis_pemohon'] ?? '') === 'Ormawa') {
                $errors['ormawa_id'] = 'Organisasi mahasiswa wajib dipilih dari daftar Ormawa terverifikasi.';
            }

            // Yudisium: Dosen PA wajib dari relasi akademik yang sudah dikonfirmasi
            if ($layanan->kode === '15_16' || $layanan->slug === 'yudisium') {
                if (! $dosenPaRelasiYudisium) {
                    $errors['dosen_pa_id'] = 'Anda belum memiliki relasi Dosen PA yang dikonfirmasi. Ajukan relasi Dosen PA terlebih dahulu sebelum mendaftar yudisium.';
                } else {
                    $dataForm['dosen_pa_id'] = $dosenPaRelasiYudisium->id;
                }

                $pengaturanSistem = app(PengaturanService::class);
                $dataForm['nominal_bayar'] = $pengaturanSistem->biayaYudisium();
                $dataForm['rekening_tujuan'] = $pengaturanSistem->rekeningYudisiumTeks();
            }

            // Validasi saling eksklusif Pembimbing / Penguji / Kaprodi / Sekprodi (PA dikecualikan)
            $slotEksklusif = [
                'pembimbing_1_id' => 'Dosen Pembimbing 1',
                'pembimbing_2_id' => 'Dosen Pembimbing 2',
                'pembimbing_nama' => 'Dosen Pembimbing',
                'penguji_1_nama' => 'Dosen Penguji 1',
                'penguji_2_nama' => 'Dosen Penguji 2',
                'penguji_1_id' => 'Dosen Penguji 1',
                'penguji_2_id' => 'Dosen Penguji 2',
                'kaprodi_id' => 'Kaprodi',
                'sekprodi_id' => 'Sekprodi',
            ];
            $dosenTerpakai = [];
            foreach ($slotEksklusif as $kunciSlot => $labelSlot) {
                $nilaiSlot = $dataForm[$kunciSlot] ?? null;
                if ($nilaiSlot === null || $nilaiSlot === '') {
                    continue;
                }
                $idDosen = (string) $nilaiSlot;
                if (isset($dosenTerpakai[$idDosen])) {
                    $errors[$kunciSlot] = "{$labelSlot} tidak boleh sama dengan {$dosenTerpakai[$idDosen]} pada formulir yang sama.";
                } else {
                    $dosenTerpakai[$idDosen] = $labelSlot;
                }
            }

            if (
                ! empty($dataForm['kaprodi_id'])
                && ! empty($dataForm['sekprodi_id'])
                && (string) $dataForm['kaprodi_id'] === (string) $dataForm['sekprodi_id']
            ) {
                $errors['sekprodi_id'] = 'Kaprodi dan Sekprodi tidak boleh diisi oleh orang yang sama dalam satu formulir.';
            }

            // Validasi K1 & D2: Akumulasi Cuti Akademik Maksimal 2 Semester & Blokir Cuti Ganda (Layanan 10)
            if (($layanan->kode === '10' || $layanan->slug === 'cuti-akademik') && ! isset($errors['durasi_semester'])) {
                $cutiService = app(CutiMahasiswaService::class);
                if ($cutiService->sedangCuti($pemohon, $pengajuan->id)) {
                    $errors['durasi_semester'] = 'Anda masih tercatat sedang cuti akademik. Ajukan Aktif Kuliah Kembali terlebih dahulu sebelum mengajukan cuti baru.';
                }

                if (! isset($errors['durasi_semester'])) {
                    $pesanDuplikatPeriode = $cutiService->adaCutiPadaPeriode(
                        $pemohon->id,
                        isset($dataForm['semester_mulai']) ? (string) $dataForm['semester_mulai'] : null,
                        isset($dataForm['tahun_akademik_mulai']) ? (string) $dataForm['tahun_akademik_mulai'] : null,
                        $pengajuan->id
                    );
                    if ($pesanDuplikatPeriode !== null) {
                        $errors['tahun_akademik_mulai'] = $pesanDuplikatPeriode;
                    }
                }

                $kuotaCuti = $this->ringkasanKuotaCuti($pemohon, $layanan, $pengajuan->id);
                if ($kuotaCuti['batas_maksimal'] !== null && ! isset($errors['durasi_semester'])) {
                    $durasiDiminta = $this->parseDurasiSemesterCuti($dataForm['durasi_semester'] ?? '1 Semester');

                    if (($kuotaCuti['total_terpakai'] + $durasiDiminta) > $kuotaCuti['batas_maksimal']) {
                        $errors['durasi_semester'] = "Akumulasi cuti akademik maksimal adalah {$kuotaCuti['batas_maksimal']} semester. Riwayat cuti Anda sebelumnya telah mencapai {$kuotaCuti['total_terpakai']} semester.";
                    }
                }
            }

            if (($layanan->kode === '11' || $layanan->slug === 'aktif-kuliah-kembali')
                && ! app(CutiMahasiswaService::class)->sedangCuti($pemohon)) {
                $errors['tahun_akademik_aktif'] = 'Tidak ditemukan catatan cuti akademik yang sedang berlangsung. Hubungi Super Admin bila data cuti Anda belum tercatat.';
            }

            // Validasi Khusus Remedial (Layanan 17_18 / slug: remedial)
            if ($this->adalahLayananRemedial($layanan) && $galatRemedial !== []) {
                $errors = array_merge($errors, $galatRemedial);
            }

            // 2. Validasi Berkas Persyaratan Wajib (dengan evaluasi kondisi)
            foreach ($layanan->persyaratan as $syarat) {
                if ($syarat->kelas_berkas === KelasBerkas::Admin) {
                    continue;
                }

                // Slot nonaktif (mis. repositori yudisium) dilewati
                if ($syarat->is_active === false) {
                    continue;
                }

                // Slot pasca-persetujuan (tahap Kirim Persetujuan setelah TTD Dekan) tidak diunggah pada pengajuan awal
                if ($syarat->adalahPascaPersetujuan()) {
                    continue;
                }

                // Bukti Turnitin yudisium dipilih dari Layanan 13 (opsional), bukan diunggah ulang
                if ($layanan->kode === '15_16' && $syarat->kode_slot === 'bukti_turnitin') {
                    if ($syarat->wajib && ! $pengajuan->yudisium?->pengajuan_turnitin_id) {
                        $errors['pengajuan_turnitin_id'] = 'Pilih bukti Turnitin dari pengajuan Turnitin Anda (Layanan 13) sebelum mengajukan yudisium.';
                    }

                    continue;
                }

                // Transkrip Nilai dikumpulkan di tahap Isi Data (Pendaftaran Yudisium), bukan ulang di unggah fakultas.
                if ($layanan->kode === '15_16' && $syarat->kode_slot === YudisiumService::KODE_SLOT_TRANSKRIP_PA) {
                    continue;
                }

                // Otomatisasi D4: Tautkan bukti cuti resmi sebelumnya dari sistem untuk Layanan 10 & 11 bila tersedia
                if (
                    ($layanan->kode === '10' && $syarat->kode_slot === 'cuti_ket_fakultas')
                    || ($layanan->kode === '11' && $syarat->kode_slot === 'aktif_surat_cuti')
                ) {
                    app(CutiMahasiswaService::class)->tautkanBerkasCutiOtomatisKePengajuan($pengajuan, $syarat, $pemohon);
                }

                // Remedial (17_18): Formulir Pendaftaran Remedial diotomatisasi sistem (tidak perlu unggah manual)
                if ($this->adalahLayananRemedial($layanan) && $syarat->kode_slot === RemedialService::SLOT_FORMULIR) {
                    continue;
                }

                // Remedial (17_18): KTM opsional otomatis ditarik dari berkas profil akun bila tersedia
                if ($this->adalahLayananRemedial($layanan) && $syarat->kode_slot === RemedialService::SLOT_KTM) {
                    app(RemedialService::class)->tautkanKtmOtomatisKePengajuan($pengajuan, $syarat, $pemohon);
                }

                if (! $syarat->apakahWajib($dataForm)) {
                    continue;
                }

                // Pengecualian K3 & D4: Jika aktif_surat_cuti dan riwayat/dokumen cuti sebelumnya tercatat resmi di sistem
                if ($syarat->kode_slot === 'aktif_surat_cuti') {
                    $cutiSebelumnyaAda = ! empty($pengajuan->pengajuan_sebelumnya_id)
                        || app(CutiMahasiswaService::class)->cariDokumenCutiResmiTerakhir($pemohon, $pengajuan->id) !== null;

                    if ($cutiSebelumnyaAda) {
                        continue;
                    }
                }

                $adaBerkas = $pengajuan->berkas()
                    ->where('persyaratan_id', $syarat->id)
                    ->where('aktif', true)
                    ->exists();

                if (! $adaBerkas) {
                    $errors['berkas_'.$syarat->kode_slot] = "Persyaratan berkas '{$syarat->nama_persyaratan}' wajib diunggah.";
                }
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            // Buang isian kolom bersyarat yang tidak aktif (mis. daftar anggota saat jenis pengajuan Personal)
            $kolomTidakAktif = $layanan->kolom->filter(fn ($kolom) => ! $kolom->apakahAktif($dataForm));
            foreach ($kolomTidakAktif as $kolom) {
                unset($dataForm[$kolom->nama_kolom]);
            }

            // 3. Normalisasi Isian Data Formulir
            $dataFormNormalized = [];
            foreach ($dataForm as $key => $v) {
                if (is_string($v)) {
                    if (in_array($key, ['nama', 'nama_mahasiswa', 'nama_ketua', 'nama_wali'], true)) {
                        $dataFormNormalized[$key] = $this->normalisasiService->kapitalisasiNama($v);
                    } elseif (in_array($key, ['keperluan', 'alasan', 'catatan'], true)) {
                        $dataFormNormalized[$key] = $this->normalisasiService->bersihkanSpasi($v);
                    } elseif (in_array($key, ['tujuan_surat', 'instansi', 'judul_penelitian', 'judul_kegiatan'], true)) {
                        $dataFormNormalized[$key] = $this->normalisasiService->kapitalisasiJudul($v);
                    } elseif ($key === 'semester') {
                        $dataFormNormalized[$key] = $this->normalisasiService->formatSemester($v);
                    } elseif (in_array($key, ['no_hp', 'kontak', 'whatsapp'], true)) {
                        $dataFormNormalized[$key] = $this->normalisasiService->formatWhatsAppSimpan($v);
                        $dataFormNormalized[$key.'_cetak'] = $this->normalisasiService->formatWhatsAppCetak($v);
                    } else {
                        $dataFormNormalized[$key] = $this->normalisasiService->bersihkanSpasi($v);
                    }
                } else {
                    $dataFormNormalized[$key] = $v;
                }
            }

            // 4. Susun dan Bekukan Snapshot Data Akun & Permohonan
            $kontakPemohon = $sebagaiDosen
                ? ($pemohon->profilDosen?->no_wa ?? '')
                : ($pemohon->profilMahasiswa?->no_hp ?? $pemohon->profilMahasiswa?->no_wa ?? $pemohon->profilDosen?->no_wa ?? '');
            $namaPemohonSnapshot = ($sebagaiDosen && $pemohon->profilDosen)
                ? ($pemohon->name.($pemohon->profilDosen->gelar ? ', '.$pemohon->profilDosen->gelar : ''))
                : ($pemohon->profilDosen && ! $pemohon->profilMahasiswa
                    ? ($pemohon->name.($pemohon->profilDosen->gelar ? ', '.$pemohon->profilDosen->gelar : ''))
                    : $this->normalisasiService->kapitalisasiNama($pemohon->name));

            $snapshotData = [
                'pemohon' => [
                    'id' => $pemohon->id,
                    'is_dosen' => $sebagaiDosen,
                    'nama' => $namaPemohonSnapshot,
                    'nim' => $sebagaiDosen ? '' : ($pemohon->profilMahasiswa?->nim ?? ''),
                    'nidn' => $pemohon->profilDosen?->nidn ?? '',
                    'prodi' => $sebagaiDosen
                        ? ($pemohon->profilDosen?->prodi?->nama ?? '')
                        : ($pemohon->profilMahasiswa?->prodi?->nama ?? $pemohon->profilDosen?->prodi?->nama ?? ''),
                    'prodi_id' => $sebagaiDosen
                        ? $pemohon->profilDosen?->prodi_id
                        : ($pemohon->profilMahasiswa?->prodi_id ?? $pemohon->profilDosen?->prodi_id),
                    'jenjang' => $sebagaiDosen
                        ? ($pemohon->profilDosen?->prodi?->jenjang ?? 'S1')
                        : ($pemohon->profilMahasiswa?->prodi?->jenjang ?? $pemohon->profilDosen?->prodi?->jenjang ?? 'S1'),
                    'semester' => $this->normalisasiService->formatSemester($dataForm['semester'] ?? $pemohon->profilMahasiswa?->semester_berjalan ?? 1),
                    'tahun_akademik' => $this->normalisasiService->formatTahunAkademik(),
                    'tempat_lahir' => $this->normalisasiService->kapitalisasiNama($pemohon->profilMahasiswa?->tempat_lahir ?? ''),
                    'tanggal_lahir' => $pemohon->profilMahasiswa?->tanggal_lahir?->format('d/m/Y') ?? '',
                    'email' => $pemohon->email,
                    'kontak_simpan' => $this->normalisasiService->formatWhatsAppSimpan($kontakPemohon),
                    'kontak_cetak' => $this->normalisasiService->formatWhatsAppCetak($kontakPemohon),
                ],
                'layanan' => [
                    'id' => $layanan->id,
                    'kode' => $layanan->kode,
                    'slug' => $layanan->slug,
                    'nama' => $layanan->nama,
                    'kode_surat' => $layanan->kode_surat_bawaan?->value,
                    'kerangka_pdf' => $layanan->kerangka_pdf,
                ],
                'persyaratan' => $layanan->persyaratan->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'kode_slot' => $s->kode_slot,
                        'nama_persyaratan' => $s->nama_persyaratan,
                        'deskripsi' => $s->deskripsi,
                        'wajib' => (bool) $s->wajib,
                        'tahap_unggah' => $s->tahap_unggah instanceof \BackedEnum ? $s->tahap_unggah->value : (string) ($s->tahap_unggah ?? 'awal'),
                        'format_diizinkan' => $s->format_diizinkan,
                        'kelas_berkas' => $s->kelas_berkas instanceof \BackedEnum ? $s->kelas_berkas->value : $s->kelas_berkas,
                        'ukuran_maks_mb' => (int) $s->ukuran_maks_mb,
                        'urutan' => (int) $s->urutan,
                        'kondisi_kolom' => $s->kondisi_kolom,
                        'kondisi_nilai' => $s->kondisi_nilai,
                        'kondisi_operator' => $s->kondisi_operator,
                    ];
                })->toArray(),
                'data_form' => $dataFormNormalized,
                'anggota_kelompok' => [],
                'dibekukan_pada' => now()->toIso8601String(),
            ];

            // 5. Simpan Anggota Kelompok jika ada
            if (! empty($dataForm['anggota_kelompok']) && is_array($dataForm['anggota_kelompok'])) {
                $pengajuan->anggotaKelompok()->delete();
                $urutan = 1;
                foreach ($dataForm['anggota_kelompok'] as $anggota) {
                    if (empty($anggota['nama']) || empty($anggota['nim'])) {
                        continue;
                    }
                    $namaNorm = $this->normalisasiService->kapitalisasiNama($anggota['nama']);
                    $nimNorm = trim($anggota['nim']);
                    $prodiId = $anggota['prodi_id'] ?? null;
                    $kontakNorm = isset($anggota['kontak']) ? $this->normalisasiService->formatWhatsAppSimpan($anggota['kontak']) : null;
                    $isKetua = (bool) ($anggota['is_ketua'] ?? ($urutan === 1));

                    $pengajuan->anggotaKelompok()->create([
                        'nama' => $namaNorm,
                        'nim' => $nimNorm,
                        'prodi_id' => $prodiId,
                        'kontak' => $kontakNorm,
                        'urutan' => $urutan,
                        'is_ketua' => $isKetua,
                    ]);

                    $snapshotData['anggota_kelompok'][] = [
                        'urutan' => $urutan,
                        'nama' => $namaNorm,
                        'nim' => $nimNorm,
                        'is_ketua' => $isKetua,
                    ];
                    $urutan++;
                }
            }

            // Deteksi dan tautkan pengajuan cuti sebelumnya secara otomatis untuk Layanan 11 (Aktif Kuliah Kembali)
            if ($layanan->kode === '11') {
                $cutiSebelumnya = Pengajuan::where('user_id', $pemohon->id)
                    ->whereHas('layanan', fn ($q) => $q->where('kode', '10'))
                    ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])
                    ->latest()
                    ->first();

                if ($cutiSebelumnya && empty($pengajuan->pengajuan_sebelumnya_id)) {
                    $pengajuan->pengajuan_sebelumnya_id = $cutiSebelumnya->id;
                }
            }

            // Otomatisasi keterangan riwayat cuti dari sistem untuk Layanan 10 (Cuti Akademik)
            if ($layanan->kode === '10' || $layanan->slug === 'cuti-akademik') {
                $snapshotData['riwayat_cuti_sistem'] = app(CutiMahasiswaService::class)
                    ->ringkasanRiwayatCutiOtomatis($pemohon, $pengajuan->id);
            }

            // 6. Alokasi Nomor Tiket Atomik (FRS-{tahun}-{urut 6 digit})
            if (empty($pengajuan->nomor_tiket)) {
                $pengajuan->nomor_tiket = app(PenomoranService::class)->alokasiNomorTiket();
            }

            // 6b. Bekukan nominal & rekening pembayaran pada pengajuan berbayar agar perubahan tarif tidak mengubah riwayat lama
            $nominalPembayaranBeku = $pengajuan->nominal_pembayaran;
            $pengaturanBayar = app(PengaturanService::class);
            if ($layanan->kode === '15_16' || $layanan->slug === 'yudisium') {
                $nominalYud = (int) ($dataFormNormalized['nominal_bayar'] ?? $pengaturanBayar->biayaYudisium());
                $nominalPembayaranBeku = $nominalYud > 0 ? $nominalYud : $pengaturanBayar->biayaYudisium();
                $snapshotData['pembayaran'] = array_merge(
                    is_array($snapshotData['pembayaran'] ?? null) ? $snapshotData['pembayaran'] : [],
                    [
                        'nominal_bayar' => $nominalPembayaranBeku,
                        'rekening_tujuan' => (string) ($dataFormNormalized['rekening_tujuan'] ?? $pengaturanBayar->rekeningYudisiumTeks()),
                        'sumber_dana' => 'Yudisium',
                        'tarif_beku' => true,
                    ]
                );
            } elseif ($this->adalahLayananRemedial($layanan)) {
                $nominalRem = (int) ($dataFormNormalized['nominal_bayar'] ?? 0);
                if ($nominalRem > 0) {
                    $nominalPembayaranBeku = $nominalRem;
                }
                $snapshotData['pembayaran'] = array_merge(
                    is_array($snapshotData['pembayaran'] ?? null) ? $snapshotData['pembayaran'] : [],
                    [
                        'nominal_bayar' => $nominalRem,
                        'tarif_per_sks' => (int) ($dataFormNormalized['biaya_per_sks'] ?? $pengaturanBayar->biayaRemedialPerSks()),
                        'total_sks' => (int) ($dataFormNormalized['total_sks'] ?? 0),
                        'rekening_tujuan' => (string) ($dataFormNormalized['rekening_tujuan'] ?? $pengaturanBayar->rekeningRemedialTeks()),
                        'sumber_dana' => 'Ujian Remedial',
                        'tarif_beku' => true,
                    ]
                );
            } elseif ($layanan->kode === '10' || $layanan->slug === 'cuti-akademik') {
                $prodiIdCuti = $pemohon->profilMahasiswa?->prodi_id;
                $durasiCuti = $this->parseDurasiSemesterCuti($dataFormNormalized['durasi_semester'] ?? '1 Semester');
                $tarifCutiSudahBeku = (int) ($pengajuan->snapshot_data['pembayaran']['tarif_per_semester'] ?? 0);
                $tarifCutiPerSemester = $tarifCutiSudahBeku > 0
                    ? $tarifCutiSudahBeku
                    : $pengaturanBayar->biayaCutiUntukProdi($prodiIdCuti !== null ? (int) $prodiIdCuti : null);
                $nominalCuti = $tarifCutiPerSemester * $durasiCuti;
                $nominalPembayaranBeku = $nominalCuti;
                $snapshotData['pembayaran'] = array_merge(
                    is_array($snapshotData['pembayaran'] ?? null) ? $snapshotData['pembayaran'] : [],
                    [
                        'nominal_bayar' => $nominalCuti,
                        'tarif_per_semester' => $tarifCutiPerSemester,
                        'durasi_semester' => $durasiCuti,
                        'prodi_id' => $prodiIdCuti,
                        'rekening_tujuan' => $pengaturanBayar->rekeningCutiTeks(),
                        'sumber_dana' => 'Cuti Akademik (25% SPP)',
                        'tarif_beku' => true,
                    ]
                );
            }

            // 7. Update Model Pengajuan
            $pengajuan->snapshot_data = $snapshotData;
            if ($nominalPembayaranBeku !== null && $nominalPembayaranBeku > 0) {
                $pengajuan->nominal_pembayaran = $nominalPembayaranBeku;
            }
            $pengajuan->status = StatusPengajuan::Diajukan;
            $pengajuan->langkah_saat_ini = 'verifikasi_admin';
            $pengajuan->diproses_oleh = null;
            $pengajuan->diproses_pada = null;
            if ($adalahKirimUlangRevisi) {
                $pengajuan->ditolak_oleh = null;
                $pengajuan->ditolak_pada = null;
            }
            $pengajuan->save();

            // Otomatisasi Remedial: terbitkan Formulir Pendaftaran Remedial ber-TTD digital Mahasiswa ke slot formulir
            if ($this->adalahLayananRemedial($layanan)) {
                app(RemedialService::class)->terbitkanFormulirMahasiswa($pengajuan, $pemohon);
            }

            // Alur TTD Luar (Layanan 12 Pindah Universitas, dst.): inisialisasi QR otomatis Pemohon & notifikasi PA/Kaprodi
            if ($layanan->butuhTtdLuarPascaDekan()) {
                app(PersetujuanTtdLuarService::class)->inisialisasiSaatDiajukan($pengajuan, $pemohon);
            }

            // Tandai berkas aktif sebagai pernah diajukan dan pangkas setiap slot maksimal 2 berkas unik
            app(BerkasService::class)->tandaiBerkasPengajuanDiajukan($pengajuan);

            // 8. Inisialisasi / Reset Status Persyaratan Pengajuan (hanya berkas pemohon)
            foreach ($layanan->persyaratan as $syarat) {
                if ($syarat->kelas_berkas === KelasBerkas::Admin) {
                    continue;
                }

                StatusPersyaratanPengajuan::firstOrCreate(
                    [
                        'pengajuan_id' => $pengajuan->id,
                        'persyaratan_id' => $syarat->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Menunggu,
                    ]
                );
            }

            if ($adalahKirimUlangRevisi) {
                $pengajuan->statusPersyaratan()
                    ->where('status', StatusPersyaratan::Ditolak)
                    ->update(['status' => StatusPersyaratan::Menunggu]);
            }

            // 9. Catat Linimasa Pengajuan
            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $adalahKirimUlangRevisi ? $statusAwal->value : null,
                'status_ke' => StatusPengajuan::Diajukan->value,
                'pelaku_id' => $pemohon->id,
                'peran_pelaku' => $pengajuan->peranPemohon($pemohon),
                'aksi' => $adalahKirimUlangRevisi ? 'Perbaikan Dikirim Ulang' : 'Pengajuan Diserahkan',
                'catatan' => $adalahKirimUlangRevisi
                    ? "Pemohon telah memperbarui data/berkas perbaikan untuk tiket {$pengajuan->nomor_tiket} dan mengirimkannya kembali untuk verifikasi Admin Fakultas."
                    : "Pengajuan permohonan {$layanan->nama} dengan nomor tiket {$pengajuan->nomor_tiket} telah resmi diserahkan pemohon dan menunggu verifikasi Admin Fakultas.",
                'created_at' => now(),
            ]);

            // 10. Catat Audit Log
            AuditLog::catat(
                $adalahKirimUlangRevisi ? 'kirim_ulang_revisi' : 'pengajuan_diajukan',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'layanan_kode' => $layanan->kode,
                    'layanan_nama' => $layanan->nama,
                ],
                $pemohon
            );

            // 11. Kirim Notifikasi Lonceng ke Admin Fakultas & Super Admin aktif
            NotifikasiAdministrasi::kirimKeStafAktif(
                $adalahKirimUlangRevisi ? new BerkasDiunggahUlang($pengajuan) : new PengajuanDiajukan($pengajuan)
            );

            // Jika Layanan 13 (Turnitin), kirim notifikasi lonceng ke mahasiswa pemohon
            if ($layanan->kode === '13') {
                $pemohon->notify(new NotifikasiTurnitinMahasiswa($pengajuan, 'diajukan'));
            }

            return $pengajuan;
        });
    }

    /**
     * Hitung nomor urut "Pemeriksaan Ke-" secara otomatis untuk Layanan 13 (Cek Turnitin).
     * Dihitung dari seluruh tiket resmi mahasiswa (selain Draf dan Dibatalkan).
     * Pada revisi di tiket yang sama, nilai pemeriksaan dipertahankan.
     */
    public function hitungPemeriksaanTurnitinKe(User $pemohon, ?Layanan $layanan = null, ?Pengajuan $pengajuanSaatIni = null): int
    {
        $sudahPernahDiajukan = $pengajuanSaatIni !== null
            && (
                ! in_array($pengajuanSaatIni->status, [StatusPengajuan::Draf, StatusPengajuan::Dibatalkan], true)
                || ! empty($pengajuanSaatIni->nomor_tiket)
            );

        if ($sudahPernahDiajukan) {
            $tersimpan = (int) ($pengajuanSaatIni->snapshot_data['data_form']['pengajuan_ke'] ?? 0);
            if ($tersimpan >= 1) {
                return $tersimpan;
            }
        }

        $layananId = $layanan?->id
            ?? $pengajuanSaatIni?->layanan_id
            ?? Layanan::where('kode', '13')->value('id');

        if ($layananId === null) {
            return 1;
        }

        $jumlahSebelumnya = Pengajuan::query()
            ->where('user_id', $pemohon->id)
            ->where('layanan_id', $layananId)
            ->when($pengajuanSaatIni !== null, fn ($q) => $q->where('id', '!=', $pengajuanSaatIni->id))
            ->when(
                $sudahPernahDiajukan && $pengajuanSaatIni?->created_at !== null,
                fn ($q) => $q->where('created_at', '<=', $pengajuanSaatIni->created_at)
            )
            ->whereNotIn('status', [
                StatusPengajuan::Draf->value,
                StatusPengajuan::Dibatalkan->value,
            ])
            ->count();

        return $jumlahSebelumnya + 1;
    }

    /**
     * Hitung ringkasan akumulasi kuota cuti akademik (Layanan 10) milik pemohon.
     *
     * @return array{terpakai_disetujui: int, terpakai_proses: int, total_terpakai: int, batas_maksimal: int|null, sisa_kuota: int|null, habis: bool}
     */
    public function ringkasanKuotaCuti(User $pemohon, ?Layanan $layanan = null, int|string|null $kecualikanPengajuanId = null): array
    {
        $layananId = $layanan?->id ?? Layanan::where('kode', '10')->value('id');
        $batasMaksimal = config('frs.akademik.batas_maksimal_semester_cuti', 2);
        $batasMaksimal = $batasMaksimal !== null ? (int) $batasMaksimal : null;

        // Registry cuti (mandiri + dicutikan kampus) sebagai sumber terpakai yang sudah final
        $terpakaiDisetujui = (int) CutiMahasiswa::query()
            ->where('user_id', $pemohon->id)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->when(
                $kecualikanPengajuanId !== null,
                fn ($q) => $q->where(function ($inner) use ($kecualikanPengajuanId) {
                    $inner->whereNull('pengajuan_id')
                        ->orWhere('pengajuan_id', '!=', $kecualikanPengajuanId);
                })
            )
            ->sum('durasi_semester');

        $terpakaiProses = 0;
        $pengajuanRegistryIds = CutiMahasiswa::query()
            ->where('user_id', $pemohon->id)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->whereNotNull('pengajuan_id')
            ->pluck('pengajuan_id')
            ->all();

        if ($layananId !== null) {
            $pengajuanList = Pengajuan::query()
                ->where('user_id', $pemohon->id)
                ->where('layanan_id', $layananId)
                ->when($kecualikanPengajuanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanPengajuanId))
                ->whereIn('status', [
                    StatusPengajuan::Diajukan,
                    StatusPengajuan::DalamVerifikasi,
                    StatusPengajuan::MenungguTtdLuar,
                    StatusPengajuan::MenungguKonfirmasiAkhir,
                    StatusPengajuan::Disetujui,
                    StatusPengajuan::Diterbitkan,
                    StatusPengajuan::Selesai,
                ])
                ->get();

            foreach ($pengajuanList as $item) {
                $durasi = $this->parseDurasiSemesterCuti($item->snapshot_data['data_form']['durasi_semester'] ?? '1 Semester');
                if (in_array($item->status, [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai], true)) {
                    // Hitung hanya jika belum tercatat di registry (kompatibilitas data lama)
                    if (! in_array($item->id, $pengajuanRegistryIds, true)) {
                        $terpakaiDisetujui += $durasi;
                    }
                } else {
                    $terpakaiProses += $durasi;
                }
            }
        }

        $totalTerpakai = $terpakaiDisetujui + $terpakaiProses;
        $sisaKuota = $batasMaksimal !== null ? max(0, $batasMaksimal - $totalTerpakai) : null;

        return [
            'terpakai_disetujui' => $terpakaiDisetujui,
            'terpakai_proses' => $terpakaiProses,
            'total_terpakai' => $totalTerpakai,
            'batas_maksimal' => $batasMaksimal,
            'sisa_kuota' => $sisaKuota,
            'habis' => $batasMaksimal !== null && $totalTerpakai >= $batasMaksimal,
        ];
    }

    /**
     * Ambil nilai angka durasi semester cuti dari string atau angka.
     */
    public function parseDurasiSemesterCuti(mixed $nilai): int
    {
        if (preg_match('/\d+/', (string) $nilai, $cocok)) {
            return max(1, (int) $cocok[0]);
        }

        return 1;
    }

    /**
     * Normalisasi isian Tahun Akademik Cuti dari 4 digit tahun mulai (2026) atau YYYY/YYYY menjadi YYYY/YYYY.
     */
    public function normalisasiTahunAkademikCuti(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);
        if ($teks === '') {
            return null;
        }

        if (preg_match('/^\d{4}$/', $teks)) {
            $tahunAwal = (int) $teks;
            if ($tahunAwal < 2000 || $tahunAwal > 2100) {
                return null;
            }

            return $tahunAwal.'/'.($tahunAwal + 1);
        }

        if (preg_match('/^(\d{4})\/(\d{4})$/', $teks, $cocok)) {
            $tahunAwal = (int) $cocok[1];
            $tahunAkhir = (int) $cocok[2];
            if ($tahunAwal < 2000 || $tahunAwal > 2100 || $tahunAkhir !== $tahunAwal + 1) {
                return null;
            }

            return $tahunAwal.'/'.$tahunAkhir;
        }

        return null;
    }

    /**
     * Kalkulasi otomatis nominal biaya remedial per SKS (mengikuti pengaturan tarif, default Rp 75.000 / SKS).
     */
    public static function hitungBiayaRemedial(int $totalSks, ?int $tarifPerSks = null): int
    {
        $tarif = $tarifPerSks ?? app(PengaturanService::class)->biayaRemedialPerSks();

        return max(0, $totalSks) * $tarif;
    }

    /**
     * Batalkan pengajuan oleh pemohon (jika masih Draf, Diajukan, Perlu Revisi, atau Ditolak).
     */
    public function batalkanPengajuan(Pengajuan $pengajuan, User $pelaku, string $alasan = ''): bool
    {
        if ($pengajuan->user_id !== $pelaku->id && ! $pelaku->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Anda tidak berwenang membatalkan pengajuan ini.');
        }

        if (in_array($pengajuan->status, [StatusPengajuan::Draf, StatusPengajuan::Diajukan, StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)) {
            $statusAwal = $pengajuan->status->value;
            $pengajuan->status = StatusPengajuan::Dibatalkan;
            $pengajuan->alasan_penolakan = $alasan ?: 'Dibatalkan oleh pemohon sebelum diverifikasi.';
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Dibatalkan->value,
                'pelaku_id' => $pelaku->id,
                'peran_pelaku' => $pelaku->perans->first()?->kode ?? 'pemohon',
                'aksi' => 'Pengajuan Dibatalkan',
                'catatan' => 'Permohonan dibatalkan oleh '.($pelaku->id === $pengajuan->user_id ? 'pemohon' : 'admin').': '.($alasan ?: 'Tanpa keterangan tambahan.'),
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'pengajuan_dibatalkan',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'alasan' => $alasan,
                ],
                $pelaku
            );

            if ($pelaku->id === $pengajuan->user_id && $statusAwal !== StatusPengajuan::Draf->value) {
                NotifikasiAdministrasi::kirimKeStafAktif(
                    new PengajuanDibatalkan($pengajuan, $alasan ?: null, 'admin')
                );
            } else {
                LencanaMenu::bersihkanStafAdministrasi();
            }

            return true;
        }

        if ($pengajuan->status === StatusPengajuan::DalamVerifikasi) {
            // Jika sudah dalam proses verifikasi admin, tandai permohonan batal
            $pengajuan->permohonan_batal = true;
            $pengajuan->alasan_permohonan_batal = $alasan ?: 'Pemohon mengajukan permohonan pembatalan saat proses verifikasi.';
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $pelaku->id,
                'peran_pelaku' => $pengajuan->peranPemohon($pelaku),
                'aksi' => 'Permintaan Pembatalan Diajukan',
                'catatan' => 'Pemohon meminta pembatalan pengajuan. Menunggu konfirmasi verifikator.',
                'created_at' => now(),
            ]);

            if ($pelaku->id === $pengajuan->user_id) {
                NotifikasiAdministrasi::kirimKeStafAktif(
                    new PengajuanDibatalkan($pengajuan, $alasan ?: null, 'admin', true)
                );
            } else {
                LencanaMenu::bersihkanStafAdministrasi();
            }

            return true;
        }

        throw ValidationException::withMessages([
            'status' => 'Pengajuan yang sudah disetujui, ditolak, atau diterbitkan tidak dapat dibatalkan melalui antarmuka pemohon.',
        ]);
    }

    /**
     * Tentukan apakah pemohon sedang mengajukan dalam konteks peran Dosen.
     */
    protected function sedangSebagaiDosen(User $pemohon): bool
    {
        if (! $pemohon->punyaPeran(PeranKode::Dosen)) {
            return false;
        }

        if (request()->routeIs('dasbor.dosen.*')) {
            return true;
        }

        if (request()->routeIs('dasbor.mahasiswa.*')) {
            return false;
        }

        if ($pemohon->punyaPeran(PeranKode::Mahasiswa)) {
            $peranAktif = str_replace('-', '_', strtolower((string) session('peran_aktif', '')));

            return $peranAktif !== 'mahasiswa';
        }

        return true;
    }

    /**
     * Validasi pembatasan layanan 05_* khusus untuk konteks peran Dosen (defense-in-depth).
     *
     * @throws ValidationException
     */
    protected function validasiAksesLayananDosen(User $pemohon, Layanan $layanan, bool $sebagaiDosen): void
    {
        if (! $sebagaiDosen) {
            return;
        }

        if ($layanan->kode === '05_data_penelitian') {
            throw ValidationException::withMessages([
                'layanan' => 'Layanan Surat Permohonan Data Penelitian tidak tersedia untuk akun Dosen. Gunakan layanan Surat Pengantar Izin Penelitian Dosen.',
            ]);
        }

        if ($layanan->kode === '05_kunjungan_industri' && ! $pemohon->apakahPimpinanProdiAktif()) {
            throw ValidationException::withMessages([
                'layanan' => 'Layanan Surat Izin Kunjungan Industri / Lapangan untuk akun Dosen hanya dapat diajukan oleh Ketua atau Sekretaris Program Studi atas nama Program Studi.',
            ]);
        }
    }

    /**
     * Tentukan apakah layanan merupakan Pendaftaran Ujian Remedial (17_18).
     */
    protected function adalahLayananRemedial(Layanan $layanan): bool
    {
        return $layanan->kode === '17_18' || $layanan->slug === 'remedial';
    }

    /**
     * Validasi dan parsing bobot SKS per mata kuliah remedial (bilangan bulat > 0 dan <= 3).
     */
    protected function parseSksMataKuliahRemedial(mixed $nilai): ?int
    {
        if (is_bool($nilai) || is_float($nilai) || ! is_scalar($nilai)) {
            return null;
        }

        $teks = trim((string) $nilai);
        if ($teks === '' || ! preg_match('/^\d+$/', $teks)) {
            return null;
        }

        $angka = (int) $teks;
        if ($angka < 1 || $angka > 3) {
            return null;
        }

        return $angka;
    }

    /**
     * Ekstrak sumber daftar mata kuliah remedial dari payload modern (rincian_mk) atau legacy (mata_kuliah).
     *
     * @param  array<string, mixed>  $dataForm
     * @return array{format: 'rincian_mk'|'legacy_array'|'teks'|'kosong', baris: list<mixed>}
     */
    protected function ekstrakBarisMataKuliahRemedial(array $dataForm): array
    {
        $rincianMk = $dataForm['rincian_mk'] ?? null;
        if (is_string($rincianMk)) {
            $decoded = json_decode($rincianMk, true);
            $rincianMk = is_array($decoded) ? $decoded : null;
        }

        if (is_array($rincianMk)) {
            return [
                'format' => 'rincian_mk',
                'baris' => array_values($rincianMk),
            ];
        }

        $kandidat = $dataForm['mata_kuliah'] ?? $dataForm['daftar_mata_kuliah'] ?? null;
        if (is_string($kandidat)) {
            $decoded = json_decode($kandidat, true);
            if (is_array($decoded)) {
                $kandidat = $decoded;
            } elseif (trim($kandidat) !== '') {
                return [
                    'format' => 'teks',
                    'baris' => [],
                ];
            } else {
                return [
                    'format' => 'kosong',
                    'baris' => [],
                ];
            }
        }

        if (is_array($kandidat)) {
            $sample = collect($kandidat)->first(fn ($baris): bool => is_array($baris));
            $adalahRincianBaru = is_array($sample)
                && array_key_exists('nama', $sample)
                && ! array_key_exists('nama_mk', $sample);

            return [
                'format' => $adalahRincianBaru ? 'rincian_mk' : 'legacy_array',
                'baris' => array_values($kandidat),
            ];
        }

        return [
            'format' => 'kosong',
            'baris' => [],
        ];
    }

    /**
     * Sinkronkan total_sks otomatis pada penyimpanan draf remedial tanpa membuang isian baris parsial.
     *
     * @param  array<string, mixed>  $dataForm
     * @return array<string, mixed>
     */
    protected function sinkronisasiTotalSksDrafRemedial(array $dataForm): array
    {
        $ekstrak = $this->ekstrakBarisMataKuliahRemedial($dataForm);
        if (! in_array($ekstrak['format'], ['rincian_mk', 'legacy_array'], true)) {
            return $dataForm;
        }

        $totalSksValid = 0;
        foreach ($ekstrak['baris'] as $baris) {
            if (! is_array($baris)) {
                continue;
            }

            $sksValid = $this->parseSksMataKuliahRemedial($baris['sks'] ?? null);
            if ($sksValid !== null) {
                $totalSksValid += $sksValid;
            }
        }

        $dataForm['total_sks'] = $totalSksValid;

        return $dataForm;
    }

    /**
     * Normalisasi rincian MK remedial, sinkronkan total_sks otomatis dari kolom SKS tiap baris,
     * dan validasi bobot SKS per MK (bilangan bulat 1-3), jumlah MK (maks 4), nilai lama, serta total SKS (1-9).
     *
     * @param  array<string, mixed>  $dataForm
     * @return array{dataForm: array<string, mixed>, errors: array<string, string>}
     */
    protected function prosesDanValidasiRemedial(array $dataForm): array
    {
        $ekstrak = $this->ekstrakBarisMataKuliahRemedial($dataForm);
        $errors = [];
        $nilaiLamaDiizinkan = ['B-', 'C+', 'C', 'D', 'E'];
        $totalSksAkumulasi = 0;

        if (in_array($ekstrak['format'], ['rincian_mk', 'legacy_array'], true)) {
            $barisTerisi = [];

            foreach ($ekstrak['baris'] as $idx => $baris) {
                if (! is_array($baris)) {
                    continue;
                }

                $nomorBaris = $idx + 1;
                $namaMk = trim((string) ($baris['nama'] ?? $baris['nama_mk'] ?? ''));
                $kodeMk = trim((string) ($baris['kode'] ?? $baris['kode_mk'] ?? ''));
                $sksRaw = $baris['sks'] ?? null;
                $sksTeks = (! is_bool($sksRaw) && is_scalar($sksRaw)) ? trim((string) $sksRaw) : '';
                $adaNilaiLama = array_key_exists('nilai_lama', $baris) && trim((string) ($baris['nilai_lama'] ?? '')) !== '';

                if ($namaMk === '' && $kodeMk === '' && $sksTeks === '' && ! $adaNilaiLama) {
                    continue;
                }

                if ($namaMk === '' && ! isset($errors['mata_kuliah'])) {
                    $errors['mata_kuliah'] = "Nama mata kuliah pada baris {$nomorBaris} wajib diisi.";
                }

                if ($kodeMk === '' && ! isset($errors['mata_kuliah'])) {
                    $errors['mata_kuliah'] = "Kode mata kuliah pada baris {$nomorBaris} wajib diisi.";
                }

                $sksValid = $this->parseSksMataKuliahRemedial($sksRaw);
                if ($sksValid === null) {
                    if (! isset($errors['mata_kuliah'])) {
                        $labelMk = $namaMk !== '' ? "mata kuliah {$namaMk} (baris {$nomorBaris})" : "baris {$nomorBaris}";
                        $errors['mata_kuliah'] = "SKS pada {$labelMk} hanya bisa diambil di rentang 1-3.";
                    }

                    if (! is_bool($sksRaw) && ! is_float($sksRaw) && is_scalar($sksRaw) && preg_match('/^\d+$/', trim((string) $sksRaw))) {
                        $sksMentah = (int) trim((string) $sksRaw);
                        if ($sksMentah > 0) {
                            $totalSksAkumulasi += $sksMentah;
                        }
                    }
                } else {
                    $totalSksAkumulasi += $sksValid;
                }

                $nilaiLamaNormal = null;
                if ($adaNilaiLama) {
                    $nilaiLama = strtoupper(trim((string) ($baris['nilai_lama'] ?? '')));
                    if (! in_array($nilaiLama, $nilaiLamaDiizinkan, true)) {
                        $labelNama = $namaMk !== '' ? $namaMk : 'Mata Kuliah '.$nomorBaris;
                        $errors["mata_kuliah_{$idx}_nilai"] = "Nilai lama {$labelNama} ({$nilaiLama}) tidak memenuhi syarat remedial. Hanya nilai B-, C+, C, D, dan E yang diizinkan.";
                    } else {
                        $nilaiLamaNormal = $nilaiLama;
                    }
                }

                if ($ekstrak['format'] === 'rincian_mk') {
                    $itemBaris = [
                        'nama' => $namaMk,
                        'kode' => strtoupper($kodeMk),
                        'sks' => $sksValid,
                    ];
                    if ($nilaiLamaNormal !== null) {
                        $itemBaris['nilai_lama'] = $nilaiLamaNormal;
                    }
                    $barisTerisi[] = $itemBaris;
                } else {
                    $barisNormal = $baris;
                    $barisNormal['kode_mk'] = strtoupper($kodeMk);
                    if ($sksValid !== null) {
                        $barisNormal['sks'] = $sksValid;
                    }
                    $barisTerisi[] = $barisNormal;
                }
            }

            if ($barisTerisi === []) {
                $errors['mata_kuliah'] = 'Minimal satu mata kuliah remedial wajib diisi.';
            } elseif (count($barisTerisi) > 4) {
                $errors['mata_kuliah'] = 'Pendaftaran ujian remedial maksimal 4 mata kuliah.';
            }

            if ($ekstrak['format'] === 'rincian_mk' && $barisTerisi !== []) {
                $dataForm['rincian_mk'] = $barisTerisi;
                $dataForm['mata_kuliah'] = collect($barisTerisi)
                    ->map(function (array $b): string {
                        $label = $b['nama'];
                        if ($b['kode'] !== '') {
                            $label .= ' ('.$b['kode'].')';
                        }
                        if (! empty($b['sks'])) {
                            $label .= ' — '.$b['sks'].' SKS';
                        }

                        return $label;
                    })
                    ->implode("\n");
            } elseif ($ekstrak['format'] === 'legacy_array' && $barisTerisi !== []) {
                $dataForm['mata_kuliah'] = $barisTerisi;
            }
        } elseif ($ekstrak['format'] === 'teks') {
            $totalSksAkumulasi = (int) ($dataForm['total_sks'] ?? 0);
        } else {
            $errors['mata_kuliah'] = 'Minimal satu mata kuliah remedial wajib diisi.';
            $totalSksAkumulasi = 0;
        }

        if ($totalSksAkumulasi <= 0) {
            $errors['total_sks'] = 'Total SKS remedial wajib lebih besar dari 0.';
        } elseif ($totalSksAkumulasi > 9) {
            $errors['total_sks'] = 'Total SKS remedial tidak boleh melebihi batas kumulatif 9 SKS.';
        }

        $pengaturan = app(PengaturanService::class);
        $tarifPerSks = $pengaturan->biayaRemedialPerSks();
        $dataForm['total_sks'] = $totalSksAkumulasi;
        $dataForm['nominal_bayar'] = self::hitungBiayaRemedial($totalSksAkumulasi, $tarifPerSks);
        $dataForm['biaya_per_sks'] = $tarifPerSks;
        $dataForm['rekening_tujuan'] = $pengaturan->rekeningRemedialTeks();

        return [
            'dataForm' => $dataForm,
            'errors' => $errors,
        ];
    }
}
