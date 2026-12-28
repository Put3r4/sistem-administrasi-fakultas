<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\KelasBerkas;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PenilaianPersyaratanPa;
use App\Models\PersetujuanDosenPaYudisium;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\PerluRevisi;
use App\Notifications\YudisiumKeputusanKaprodi;
use App\Notifications\YudisiumMenungguKaprodi;
use App\Notifications\YudisiumMenungguPa;
use App\Support\DaftarDosenPilihan;
use App\Support\LencanaMenu;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class YudisiumService
{
    public const KODE_LAYANAN_YUDISIUM = '15_16';

    /** Slot berkas wajib pada tahap Isi Data (sebelum kirim ke Dosen PA). */
    public const KODE_SLOT_TRANSKRIP_PA = 'transkrip_nilai_sementara';

    /** Slot berkas Surat Persetujuan Yudisium yang terisi otomatis setelah PA & Kaprodi menyetujui. */
    public const KODE_SLOT_SURAT_PERSETUJUAN = 'surat_persetujuan_yudisium_ttd';

    /**
     * Ambil persyaratan Surat Persetujuan Yudisium untuk pengisian otomatis setelah pengesahan Kaprodi.
     */
    public function persyaratanSuratPersetujuan(?Layanan $layanan = null): ?PersyaratanLayanan
    {
        $layanan ??= Layanan::query()->where('kode', self::KODE_LAYANAN_YUDISIUM)->first();
        if (! $layanan) {
            return null;
        }

        return PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kode_slot', self::KODE_SLOT_SURAT_PERSETUJUAN)
            ->first();
    }

    /**
     * Pastikan program studi mahasiswa sudah memiliki Ketua Program Studi aktif.
     */
    public function pastikanKaprodiTersedia(Pengajuan $pengajuan): User
    {
        $kaprodi = $this->cariKaprodi($pengajuan);
        if (! $kaprodi) {
            throw ValidationException::withMessages([
                'kaprodi' => 'Kaprodi belum ditetapkan untuk program studi ini.',
            ]);
        }

        return $kaprodi;
    }

    /**
     * Ambil persyaratan Transkrip Nilai untuk fase Isi Data yudisium.
     */
    public function persyaratanTranskripPa(?Layanan $layanan = null): ?PersyaratanLayanan
    {
        $layanan ??= Layanan::query()->where('kode', self::KODE_LAYANAN_YUDISIUM)->first();
        if (! $layanan) {
            return null;
        }

        return PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kode_slot', self::KODE_SLOT_TRANSKRIP_PA)
            ->first();
    }

    /**
     * Pastikan berkas Transkrip Nilai sudah diunggah pada pengajuan yudisium.
     */
    public function pastikanBerkasTranskripPa(Pengajuan $pengajuan): void
    {
        $syarat = $this->persyaratanTranskripPa($pengajuan->layanan);
        if (! $syarat) {
            return;
        }

        $adaBerkas = $pengajuan->berkas()
            ->where('persyaratan_id', $syarat->id)
            ->where('aktif', true)
            ->exists();

        if (! $adaBerkas) {
            throw ValidationException::withMessages([
                'berkas_'.self::KODE_SLOT_TRANSKRIP_PA => "Persyaratan berkas '{$syarat->nama_persyaratan}' wajib diunggah sebelum mengirim ke Dosen PA.",
            ]);
        }
    }

    /**
     * Daftarkan data yudisium dari pengajuan mahasiswa.
     */
    public function daftarkanYudisium(Pengajuan $pengajuan, array $data, User $pemohon): PendaftaranYudisium
    {
        return DB::transaction(function () use ($pengajuan, $data, $pemohon) {
            $aktor = $data['aktor'] ?? null;
            $dariDosen = $aktor instanceof User
                && ! ($aktor->punyaPeran([PeranKode::Mahasiswa]) || $aktor->is($pemohon));

            if ($dariDosen) {
                // Sinkronisasi isian PA/Pembimbing: jangan timpa pilihan mahasiswa
                unset($data['dosen_pa_id']);
            } else {
                // Mahasiswa wajib memakai Dosen PA dari relasi akademik yang sudah dikonfirmasi
                $dosenPaRelasi = $this->dosenPaDariRelasi($pemohon);
                if ($dosenPaRelasi) {
                    $data['dosen_pa_id'] = $dosenPaRelasi;
                }
            }

            $eksisting = PendaftaranYudisium::query()->where('pengajuan_id', $pengajuan->id)->first();
            $ada = $eksisting !== null;

            // Kunci data terverifikasi PA/Kaprodi setelah mahasiswa melewati tahap Persiapan/RevisiMahasiswa
            if ($ada && ! $dariDosen) {
                $tahapSaatIni = $eksisting->tahap instanceof TahapYudisium
                    ? $eksisting->tahap->value
                    : (string) ($eksisting->tahap ?? TahapYudisium::Persiapan->value);

                if (! in_array($tahapSaatIni, [TahapYudisium::Persiapan->value, TahapYudisium::RevisiMahasiswa->value], true)) {
                    return $eksisting;
                }
            }

            $nilaiTaMasuk = $data['nilai_ta'] ?? null;
            $predikatTaOtomatis = $data['predikat_ta'] ?? ($nilaiTaMasuk !== null ? PendaftaranYudisium::predikatNilaiTa($nilaiTaMasuk) : null);

            $nilai = [
                'dosen_pa_id' => $data['dosen_pa_id'] ?? ($ada ? null : $this->dosenPaDariRelasi($pemohon)),
                'judul_skripsi_id' => $data['judul_skripsi'] ?? $data['judul_skripsi_id'] ?? null,
                'judul_skripsi_en' => $data['judul_skripsi_en'] ?? null,
                'pembimbing_nama' => $this->namaDosenYudisium(array_key_exists('pembimbing_nama', $data) ? $data['pembimbing_nama'] : ($ada ? null : $this->pembimbingTugasAkhirDariRelasi($pemohon))),
                'penguji_1_nama' => $this->namaDosenYudisium($data['penguji_1_nama'] ?? null),
                'penguji_2_nama' => $this->namaDosenYudisium($data['penguji_2_nama'] ?? null),
                'nilai_ta' => $nilaiTaMasuk,
                'predikat_ta' => $predikatTaOtomatis,
                'ukuran_toga' => $data['ukuran_toga'] ?? $data['ukuran_jas'] ?? null,
                'pesan_kesan' => $data['pesan_kesan'] ?? null,
            ];

            // Jangan timpa isian yang sudah ada dengan null (mis. simpan draf fase fakultas tanpa form).
            if ($dariDosen || $ada) {
                $nilai = array_filter($nilai, fn ($v) => $v !== null);
            }

            $pendaftaran = PendaftaranYudisium::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id],
                $nilai
            );

            if (! $ada) {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::Persiapan->value,
                    'status_pa' => 'Menunggu',
                    'status_kaprodi' => 'Menunggu',
                ]);
            } elseif ($pendaftaran->tahap === null) {
                $pendaftaran->update(['tahap' => TahapYudisium::Persiapan->value]);
            }

            $persetujuanEksisting = PersetujuanDosenPaYudisium::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->first();

            if (! $persetujuanEksisting || $persetujuanEksisting->status !== 'Disetujui') {
                PersetujuanDosenPaYudisium::updateOrCreate(
                    ['pengajuan_id' => $pengajuan->id],
                    [
                        'dosen_id' => $data['dosen_pa_id'] ?? $pendaftaran->dosen_pa_id,
                        'status' => 'Menunggu',
                    ]
                );
            }

            return $pendaftaran;
        });
    }

    private function dosenPaDariRelasi(User $pemohon): ?int
    {
        try {
            $dosenPa = app(RelasiAkademikService::class)->dosenPaAktifMahasiswa($pemohon);
            if ($dosenPa) {
                return (int) $dosenPa->id;
            }
        } catch (\Throwable) {
            // lanjut ke fallback sementara
        }

        $profil = $pemohon->profilMahasiswa()->first();
        $id = $profil?->dosen_pa_sementara_id;

        if ($id && DaftarDosenPilihan::adalahDosenAktif($id)) {
            return (int) $id;
        }

        return null;
    }

    private function pembimbingTugasAkhirDariRelasi(User $pemohon): ?string
    {
        try {
            $relasi = $pemohon->relasiSebagaiMahasiswa()
                ->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value])
                ->aktif()
                ->whereHas('dosen', fn ($q) => $q->aktifUntukPilihan())
                ->orderByRaw("CASE WHEN jenis = 'pembimbing_1' THEN 0 ELSE 1 END")
                ->with('dosen.profilDosen')
                ->first();
            $dosen = $relasi?->dosen;

            return $dosen ? DaftarDosenPilihan::namaUntukArsip($dosen) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Kaprodi Prodi mahasiswa (dari jabatan dosen aktif), null bila belum ada. */
    public function cariKaprodi(Pengajuan $pengajuan): ?User
    {
        $pengajuan->loadMissing('user.profilMahasiswa');
        $pemohon = $pengajuan->user;
        $prodiId = $pemohon?->profilMahasiswa?->prodi_id;
        if (! $prodiId) {
            return null;
        }

        $dosen = User::query()
            ->aktifUntukPilihan()
            ->whereHas('jabatanDosen', fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)
                ->where('prodi_id', $prodiId)
                ->aktif())
            ->with(['jabatanDosen' => fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)->where('prodi_id', $prodiId)->aktif()])
            ->first();

        return $dosen;
    }

    public function pengajuanYudisiumAktif(): Collection
    {
        return Pengajuan::query()
            ->whereHas('layanan', fn ($q) => $q->where('kode', self::KODE_LAYANAN_YUDISIUM))
            ->whereHas('yudisium')
            ->with(['user.profilMahasiswa.prodi', 'yudisium', 'layanan', 'berkasAktif.persyaratan', 'yudisium.dosenPa', 'yudisium.kaprodi', 'yudisium.pengajuanTurnitin'])
            ->get();
    }

    public function syaratUntukProdi(Pengajuan $pengajuan): ?PersyaratanLayanan
    {
        $layananId = $pengajuan->layanan_id;

        return PersyaratanLayanan::query()
            ->where('layanan_id', $layananId)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->get()
            ->first(fn ($p) => $p->kondisi_kolom && str_contains((string) $p->kondisi_kolom, 'bukti_turnitin'));
    }

    /** Daftar pengajuan Turnitin milik mahasiswa yang boleh dipilih. */
    public function daftarTurnitinPilihan(User $mahasiswa, string $judulSkripsi = ''): array
    {
        $pengajuan = Pengajuan::query()
            ->where('user_id', $mahasiswa->id)
            ->whereHas('layanan', fn ($q) => $q->where('kode', '13'))
            ->whereIn('status', [StatusPengajuan::Diterbitkan->value, StatusPengajuan::Selesai->value])
            ->orderByDesc('updated_at')
            ->with(['dokumen' => fn ($q) => $q->latest('id')->limit(1)])
            ->get();

        return $pengajuan->map(function (Pengajuan $p) use ($judulSkripsi) {
            $snapshot = $p->snapshot_data ?? [];
            $statusKelolosan = data_get($snapshot, 'hasil_turnitin.status_kelolosan');
            $dokumen = $p->dokumen instanceof Collection ? $p->dokumen->first() : $p->dokumen;
            $layakKelola = $statusKelolosan === 'LOLOS';
            $layakBerkas = ! $dokumen || $dokumen->status !== 'Dibatalkan';
            $judulDokumen = data_get($snapshot, 'data_form.judul_dokumen') ?? data_get($snapshot, 'judul') ?? $p->judul_dokumen ?? '';
            $peringatanJudul = $judulSkripsi !== '' && $judulDokumen !== '' && strtolower(trim($judulSkripsi)) !== strtolower(trim((string) $judulDokumen));

            return [
                'pengajuan' => $p,
                'nomor' => $p->nomor_tiket ?? $p->id,
                'judul' => (string) $judulDokumen,
                'layak' => (bool) ($layakKelola && $layakBerkas),
                'alasan_tidak_layak' => ! $layakKelola ? 'Belum lolos cek similaritas Turnitin.' : ($layakBerkas ? null : 'Dokumen Turnitin telah dibatalkan.'),
                'peringatan_judul' => $peringatanJudul,
            ];
        })->values()->all();
    }

    /**
     * Ubah ID dosen dari formulir menjadi nama arsip.
     * Teks lama yang bukan angka dibiarkan apa adanya.
     */
    private function namaDosenYudisium(mixed $nilai): ?string
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return null;
        }

        if (is_numeric($nilai)) {
            $dosen = User::query()->with('profilDosen')->find((int) $nilai);

            return $dosen instanceof User
                ? DaftarDosenPilihan::namaUntukArsip($dosen)
                : trim((string) $nilai);
        }

        return trim((string) $nilai);
    }

    /** Mahasiswa mengirim data yudisium ke Dosen PA (checklist Surat Persetujuan Yudisium; tanpa unggah berkas fakultas). */
    public function kirimKePa(Pengajuan $pengajuan, User $pemohon): PendaftaranYudisium
    {
        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        if ($pemohon->id !== $pengajuan->user_id) {
            throw new AuthorizationException('Hanya pemohon yang dapat mengirim data yudisium ke Dosen PA.');
        }

        $tahapVal = $pendaftaran->tahap instanceof TahapYudisium ? $pendaftaran->tahap->value : (string) ($pendaftaran->tahap ?? TahapYudisium::Persiapan->value);
        $tahap = TahapYudisium::tryFrom($tahapVal) ?? TahapYudisium::Persiapan;
        if (! in_array($tahap, [TahapYudisium::Persiapan, TahapYudisium::RevisiMahasiswa], true)) {
            throw ValidationException::withMessages(['tahap' => 'Data sudah dikirim ke Dosen PA dan sedang diproses.']);
        }

        $relasiService = app(RelasiAkademikService::class);
        $dosenPaRelasi = $relasiService->dosenPaAktifMahasiswa($pemohon);
        if (! $dosenPaRelasi) {
            $pesan = $relasiService->relasiPaMenungguMahasiswa($pemohon)
                ? 'Permintaan relasi Dosen PA Anda masih menunggu konfirmasi dosen. Tunggu konfirmasi sebelum mengirim data yudisium.'
                : 'Anda belum memiliki relasi Dosen PA yang dikonfirmasi. Ajukan relasi ke dosen yang dituju terlebih dahulu sebelum mengirim data yudisium.';

            throw ValidationException::withMessages([
                'dosen_pa_id' => $pesan,
            ]);
        }
        if ((int) $pendaftaran->dosen_pa_id !== (int) $dosenPaRelasi->id) {
            $pendaftaran->update(['dosen_pa_id' => $dosenPaRelasi->id]);
        }

        if (trim((string) ($pendaftaran->judul_skripsi_id ?? '')) === '') {
            throw ValidationException::withMessages([
                'judul_skripsi' => 'Judul skripsi wajib diisi sebelum mengirim ke Dosen PA.',
            ]);
        }

        $this->pastikanBerkasTranskripPa($pengajuan);

        $hasil = DB::transaction(function () use ($pengajuan, $pendaftaran, $pemohon) {
            $pendaftaran->update([
                'tahap' => TahapYudisium::VerifikasiPa->value,
                'status_pa' => 'Menunggu',
                'status_kaprodi' => 'Menunggu',
                'catatan_kaprodi' => null,
                'ttd_kaprodi_nama' => null,
                'ttd_kaprodi_jabatan' => null,
                'ttd_kaprodi_nidn' => null,
                'ttd_kaprodi_waktu' => null,
                'token_qr_pa' => null,
                'token_qr_kaprodi' => null,
            ]);

            app(BerkasService::class)->tandaiBerkasPengajuanDiajukan($pengajuan);

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $pemohon->id,
                'peran_pelaku' => 'mahasiswa',
                'aksi' => 'Kirim Data Yudisium ke Dosen PA',
                'catatan' => 'Data yudisium dikirim agar Dosen PA mengisi Surat Persetujuan Yudisium (checklist akademik).',
                'created_at' => now(),
            ]);
            AuditLog::catat('kirim_berkas_yudisium_ke_pa', 'pengajuan', (string) $pengajuan->id, ['tahap' => TahapYudisium::VerifikasiPa->value], $pemohon);

            return $pendaftaran->fresh();
        });

        $dosenPaRelasi->notify(new YudisiumMenungguPa($pengajuan->fresh(['user.profilMahasiswa', 'yudisium'])));
        LencanaMenu::bersihkanDosen((int) $dosenPaRelasi->id);

        return $hasil;
    }

    /** Dosen PA menilai satu berkas (Revisi / batalkan tanda). Sesuai massal saat Setujui. */
    public function nilaiBerkasPa(Pengajuan $pengajuan, int $persyaratanId, string $status, User $pa, ?string $catatan = null): PenilaianPersyaratanPa
    {
        $pendaftaran = $pengajuan->yudisium;
        $this->pastikanPaBerkasYudisium($pengajuan, $pendaftaran, $pa);

        $berkas = $pengajuan->berkasAktif()->where('persyaratan_id', $persyaratanId)->latest('id')->first();
        $persyaratan = PersyaratanLayanan::findOrFail($persyaratanId);
        $statusEnum = StatusPersyaratan::tryFrom($status) ?? StatusPersyaratan::Menunggu;

        if ($statusEnum === StatusPersyaratan::Sesuai) {
            throw ValidationException::withMessages([
                'status' => 'Penilaian Sesuai per berkas dihapus. Gunakan Setujui di akhir untuk menandai semua berkas Sesuai.',
            ]);
        }

        if ($statusEnum === StatusPersyaratan::Ditolak && trim((string) $catatan) === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan revisi wajib diisi saat menandai Revisi Berkas.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $persyaratan, $berkas, $statusEnum, $catatan, $pa) {
            $penilaian = PenilaianPersyaratanPa::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id, 'persyaratan_id' => $persyaratan->id],
                [
                    'berkas_id' => $berkas?->id,
                    'status' => $statusEnum->value,
                    'catatan' => $statusEnum === StatusPersyaratan::Ditolak ? trim((string) $catatan) : null,
                    'dosen_id' => $pa->id,
                    'dinilai_pada' => now(),
                ]
            );

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $pa->id,
                'peran_pelaku' => 'dosen',
                'aksi' => "Penilaian PA: {$persyaratan->nama_persyaratan} → {$statusEnum->value}",
                'catatan' => $catatan,
                'created_at' => now(),
            ]);
            AuditLog::catat('nilai_berkas_yudisium_pa', 'pengajuan', (string) $pengajuan->id, ['persyaratan_id' => $persyaratan->id, 'status' => $statusEnum->value], $pa);

            return $penilaian;
        });
    }

    /** Tandai seluruh persyaratan aktif (kecuali slot repositori) sebagai Sesuai. */
    public function tandaiSemuaBerkasPaSesuai(Pengajuan $pengajuan, User $pa): void
    {
        $pendaftaran = $pengajuan->yudisium;
        $this->pastikanPaBerkasYudisium($pengajuan, $pendaftaran, $pa);

        $slotAktif = $pengajuan->layanan->persyaratan()->where('is_active', true)->orderBy('urutan')->get();

        foreach ($slotAktif as $persyaratan) {
            if ($persyaratan->kode_slot === 'bukti_upload_repositori') {
                continue;
            }

            $berkas = $pengajuan->berkasAktif()->where('persyaratan_id', $persyaratan->id)->latest('id')->first();

            PenilaianPersyaratanPa::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id, 'persyaratan_id' => $persyaratan->id],
                [
                    'berkas_id' => $berkas?->id,
                    'status' => StatusPersyaratan::Sesuai->value,
                    'catatan' => null,
                    'dosen_id' => $pa->id,
                    'dinilai_pada' => now(),
                ]
            );
        }
    }

    /** Legacy: batch Sesuai diganti oleh tandaiSemuaBerkasPaSesuai saat putus setujui. */
    public function nilaiBerkasMassal(Pengajuan $pengajuan, array $persyaratanIds, User $pa): void
    {
        $this->tandaiSemuaBerkasPaSesuai($pengajuan, $pa);
    }

    private function pastikanPaBerkasYudisium(Pengajuan $pengajuan, ?PendaftaranYudisium $pendaftaran, User $pa): void
    {
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        $tahapVal = $pendaftaran->tahap instanceof TahapYudisium ? $pendaftaran->tahap->value : (string) ($pendaftaran->tahap ?? TahapYudisium::Persiapan->value);
        $tahap = TahapYudisium::tryFrom($tahapVal) ?? TahapYudisium::Persiapan;
        if ($tahap !== TahapYudisium::VerifikasiPa) {
            throw ValidationException::withMessages(['tahap' => 'Penilaian berkas yudisium hanya dibuka saat tahap Verifikasi PA.']);
        }
        if ($pa->id !== (int) $pendaftaran->dosen_pa_id && ! $pa->punyaPeran([PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Dosen PA mahasiswa yang bersangkutan yang dapat menilai berkas yudisium.');
        }
        $this->pastikanKaprodiTersedia($pengajuan);
    }

    /** Reset penilaian beriringan saat berkas baru diunggah untuk slot yang telah dinilai. */
    public function resetPenilaianSaatUnggahBaru(Pengajuan $pengajuan, int $persyaratanId): void
    {
        PenilaianPersyaratanPa::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $persyaratanId)
            ->whereIn('status', [StatusPersyaratan::Sesuai->value, StatusPersyaratan::Ditolak->value])
            ->delete();
    }

    /** Keputusan PA (Ya/Tidak) + checklist Surat Persetujuan Yudisium; setuju → MenungguKaprodi untuk pengesahan digital. */
    public function putusPa(Pengajuan $pengajuan, User $pa, array $checklist, bool $setujui, ?string $catatan = null, ?PenerbitanService $penerbitan = null): PersetujuanDosenPaYudisium
    {
        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        if ($pendaftaran->tahap !== TahapYudisium::VerifikasiPa) {
            throw ValidationException::withMessages(['tahap' => 'Pengajuan tidak sedang menunggu keputusan Dosen PA.']);
        }
        if ($pa->id !== (int) $pendaftaran->dosen_pa_id && ! $pa->punyaPeran([PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Dosen PA mahasiswa yang bersangkutan yang dapat memutus persetujuan PA.');
        }

        $kaprodi = $this->pastikanKaprodiTersedia($pengajuan);

        if (! $setujui && trim((string) $catatan) === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan wajib diisi saat mengembalikan data yudisium kepada mahasiswa.',
            ]);
        }

        $persetujuan = DB::transaction(function () use ($pengajuan, $pendaftaran, $pa, $kaprodi, $checklist, $setujui, $catatan) {
            $persetujuan = $this->simpanChecklistPa($pengajuan, $pendaftaran, $pa, $checklist, $setujui, $catatan);

            $this->sinkronChecklistKePendaftaran($pendaftaran, [
                'syarat_sks_lengkap' => $persetujuan->syarat_sks_lengkap,
                'syarat_bebas_tunggakan' => $persetujuan->syarat_bebas_tunggakan,
                'syarat_nilai_lengkap' => $persetujuan->syarat_nilai_lengkap,
                'syarat_naskah_skripsi' => $persetujuan->syarat_naskah_skripsi,
                'syarat_rekomendasi_kelulusan' => $persetujuan->syarat_rekomendasi_kelulusan,
                'syarat_tidak_ada_de' => $persetujuan->syarat_tidak_ada_de,
                'syarat_keuangan_lunas' => $persetujuan->syarat_keuangan_lunas,
                'ipk_riil' => $persetujuan->ipk_riil,
                'sks_riil' => $persetujuan->sks_riil,
                'kurikulum_universitas' => $persetujuan->kurikulum_universitas,
                'kurikulum_fakultas' => $persetujuan->kurikulum_fakultas,
                'kurikulum_prodi' => $persetujuan->kurikulum_prodi,
                'kurikulum_peminatan' => $persetujuan->kurikulum_peminatan,
                'kurikulum_pilihan' => $persetujuan->kurikulum_pilihan,
                'kurikulum_pkl_ppl_magang' => $persetujuan->kurikulum_pkl_ppl_magang,
            ]);

            if ($setujui) {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::MenungguKaprodi->value,
                    'status_pa' => 'Disetujui',
                    'status_kaprodi' => 'Menunggu',
                    'kaprodi_id' => $kaprodi->id,
                    'ttd_pa_nama' => $pa->name,
                    'ttd_pa_jabatan' => 'Dosen Pembimbing Akademik',
                    'ttd_pa_nidn' => $pa->profilDosen?->nidn ?? $pa->profilDosen?->nbm ?? null,
                    'ttd_pa_waktu' => now(),
                    'token_qr_pa' => Str::random(32),
                    'ttd_kaprodi_nama' => null,
                    'ttd_kaprodi_jabatan' => null,
                    'ttd_kaprodi_nidn' => null,
                    'ttd_kaprodi_waktu' => null,
                    'token_qr_kaprodi' => null,
                    'catatan_kaprodi' => null,
                    'diverifikasi_pa_pada' => now(),
                ]);
                $this->catatLinimasa(
                    $pengajuan,
                    $pa,
                    'Keputusan PA: Disetujui → menunggu verifikasi Kaprodi',
                    $catatan ?? 'Dosen PA menyetujui checklist akademik dan meneruskan Surat Persetujuan Yudisium ke Ketua Program Studi untuk verifikasi serta pengesahan digital.'
                );
                AuditLog::catat('keputusan_pa_yudisium', 'pengajuan', (string) $pengajuan->id, ['keputusan' => 'Disetujui', 'tahap_berikut' => TahapYudisium::MenungguKaprodi->value, 'kaprodi_id' => $kaprodi->id, 'checklist' => $checklist], $pa);
            } else {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::RevisiMahasiswa->value,
                    'status_pa' => 'Ditolak',
                    'catatan_pa' => $catatan,
                    'token_qr_pa' => null,
                    'diverifikasi_pa_pada' => now(),
                ]);
                app(BerkasService::class)->tandaiBerkasPengajuanDikembalikan($pengajuan);
                $this->catatLinimasa($pengajuan, $pa, 'Keputusan PA: Ditolak (perlu revisi)', $catatan);
                AuditLog::catat('keputusan_pa_yudisium', 'pengajuan', (string) $pengajuan->id, ['keputusan' => 'Ditolak', 'checklist' => $checklist, 'catatan' => $catatan], $pa);
            }

            return $persetujuan;
        });

        LencanaMenu::bersihkanDosen((int) $pa->id);
        LencanaMenu::bersihkanDosen((int) $kaprodi->id);
        LencanaMenu::bersihkanMahasiswa((int) $pengajuan->user_id);

        if ($setujui) {
            $kaprodi->notify(new YudisiumMenungguKaprodi($pengajuan->fresh(['user.profilMahasiswa', 'yudisium'])));
        }

        return $persetujuan;
    }

    /**
     * Keputusan Kaprodi atas Surat Persetujuan Yudisium:
     * - setujui (atau true): koreksi nilai opsional (IPK Riil, SKS Riil, Nilai TA) → terbit PDF ber-QR terpisah PA & Kaprodi lalu masuk otomatis ke slot berkas;
     * - kembalikan_pa: kembalikan ke Dosen PA untuk pemeriksaan ulang checklist & angka riil;
     * - tolak (atau false): kembalikan langsung ke Mahasiswa untuk revisi.
     *
     * @param  array{ipk_riil?: mixed, sks_riil?: mixed, nilai_ta?: mixed}  $koreksiNilai
     */
    public function putusKaprodi(
        Pengajuan $pengajuan,
        User $kaprodi,
        bool|string $keputusan,
        ?string $catatan = null,
        ?PenerbitanService $penerbitan = null,
        array $koreksiNilai = []
    ): PendaftaranYudisium {
        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        if ($pendaftaran->tahap !== TahapYudisium::MenungguKaprodi) {
            throw ValidationException::withMessages(['tahap' => 'Pengajuan tidak sedang menunggu verifikasi Ketua Program Studi.']);
        }

        $kaprodiProdi = $this->pastikanKaprodiTersedia($pengajuan);
        if ((int) $kaprodi->id !== (int) $kaprodiProdi->id && ! $kaprodi->punyaPeran([PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Ketua Program Studi aktif untuk program studi mahasiswa yang dapat memutus pengesahan ini.');
        }

        $aksi = is_bool($keputusan) ? ($keputusan ? 'setujui' : 'tolak') : strtolower(trim($keputusan));
        if (! in_array($aksi, ['setujui', 'kembalikan_pa', 'tolak'], true)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Keputusan Kaprodi tidak valid.',
            ]);
        }

        $catatanBersih = trim((string) ($catatan ?? ''));
        if ($catatanBersih === '' || mb_strlen($catatanBersih) < 3) {
            throw ValidationException::withMessages([
                'catatan' => match ($aksi) {
                    'kembalikan_pa' => 'Keterangan hasil pemeriksaan wajib diisi minimal 3 karakter saat mengembalikan data yudisium ke Dosen PA.',
                    'tolak' => 'Keterangan hasil pemeriksaan wajib diisi minimal 3 karakter saat mengembalikan data yudisium kepada mahasiswa.',
                    default => 'Keterangan hasil pemeriksaan Kaprodi wajib diisi minimal 3 karakter sebelum menyetujui yudisium.',
                },
            ]);
        }

        $perubahanNilai = [];
        $nilaiUpdatePendaftaran = [];
        $nilaiUpdatePersetujuanPa = [];

        if ($aksi === 'setujui' && $koreksiNilai !== []) {
            if (array_key_exists('ipk_riil', $koreksiNilai) && trim((string) ($koreksiNilai['ipk_riil'] ?? '')) !== '') {
                $pesanIpk = KolomLayanan::pesanGalatIpk($koreksiNilai['ipk_riil'], 'IPK Riil', 2.0, 4.0);
                if ($pesanIpk !== null) {
                    throw ValidationException::withMessages(['ipk_riil' => $pesanIpk]);
                }
                $ipkBaru = round((float) str_replace(',', '.', trim((string) $koreksiNilai['ipk_riil'])), 2);
                $ipkLama = $pendaftaran->ipk_riil !== null ? round((float) $pendaftaran->ipk_riil, 2) : null;
                if ($ipkLama === null || abs($ipkBaru - $ipkLama) > 0.001) {
                    $nilaiUpdatePendaftaran['ipk_riil'] = $ipkBaru;
                    $nilaiUpdatePersetujuanPa['ipk_riil'] = $ipkBaru;
                    $perubahanNilai['ipk_riil'] = [
                        'lama' => $ipkLama !== null ? number_format($ipkLama, 2, '.', '') : null,
                        'baru' => number_format($ipkBaru, 2, '.', ''),
                    ];
                }
            }

            if (array_key_exists('sks_riil', $koreksiNilai) && trim((string) ($koreksiNilai['sks_riil'] ?? '')) !== '') {
                $sksBaru = (int) $koreksiNilai['sks_riil'];
                if ($sksBaru < 144) {
                    throw ValidationException::withMessages(['sks_riil' => 'SKS Riil minimal 144 SKS sesuai syarat kelulusan.']);
                }
                if ($sksBaru > 250) {
                    throw ValidationException::withMessages(['sks_riil' => 'SKS Riil tidak boleh melebihi 250 SKS.']);
                }
                $sksLama = $pendaftaran->sks_riil !== null ? (int) $pendaftaran->sks_riil : null;
                if ($sksLama !== $sksBaru) {
                    $nilaiUpdatePendaftaran['sks_riil'] = $sksBaru;
                    $nilaiUpdatePersetujuanPa['sks_riil'] = $sksBaru;
                    $perubahanNilai['sks_riil'] = ['lama' => $sksLama, 'baru' => $sksBaru];
                }
            }

            if (array_key_exists('nilai_ta', $koreksiNilai) && trim((string) ($koreksiNilai['nilai_ta'] ?? '')) !== '') {
                $nilaiTaBaru = strtoupper(trim((string) $koreksiNilai['nilai_ta']));
                $nilaiTaLama = $pendaftaran->nilai_ta !== null ? strtoupper(trim((string) $pendaftaran->nilai_ta)) : null;

                if ($nilaiTaLama !== $nilaiTaBaru) {
                    if (! PendaftaranYudisium::apakahNilaiTaMemenuhiBatas($nilaiTaBaru)) {
                        throw ValidationException::withMessages([
                            'nilai_ta' => 'Nilai Tugas Akhir minimal B (pilih A, A-, B+, atau B).',
                        ]);
                    }
                    $nilaiUpdatePendaftaran['nilai_ta'] = $nilaiTaBaru;
                    $nilaiUpdatePendaftaran['predikat_ta'] = PendaftaranYudisium::predikatNilaiTa($nilaiTaBaru);
                    $perubahanNilai['nilai_ta'] = ['lama' => $nilaiTaLama, 'baru' => $nilaiTaBaru];
                }
            }
        }

        $hasil = DB::transaction(function () use (
            $pengajuan,
            $pendaftaran,
            $kaprodi,
            $kaprodiProdi,
            $aksi,
            $catatanBersih,
            $penerbitan,
            $perubahanNilai,
            $nilaiUpdatePendaftaran,
            $nilaiUpdatePersetujuanPa
        ) {
            if ($aksi === 'setujui') {
                $kaprodi->loadMissing('profilDosen');
                $pernahTerbitSpy = Dokumen::query()
                    ->where('pengajuan_id', $pengajuan->id)
                    ->where(function ($query): void {
                        $query->where('kode_surat', KodeSurat::SPY->value)
                            ->orWhere('jenis_dokumen', Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM)
                            ->orWhere('nomor_surat', 'like', 'FORM-PERSETUJUAN-YUDISIUM%');
                    })
                    ->exists();

                // Rotasi token baru saat penerbitan ulang agar QR dokumen lama yang dibatalkan tetap terpisah.
                $tokenQrPa = ($pernahTerbitSpy || ! $pendaftaran->token_qr_pa)
                    ? Str::random(32)
                    : $pendaftaran->token_qr_pa;
                $tokenQrKaprodi = Str::random(32);

                $pendaftaran->update(array_merge($nilaiUpdatePendaftaran, [
                    'tahap' => TahapYudisium::SiapDiajukan->value,
                    'kaprodi_id' => $kaprodiProdi->id,
                    'status_kaprodi' => 'Disetujui',
                    'catatan_kaprodi' => $catatanBersih !== '' ? $catatanBersih : null,
                    'ttd_kaprodi_nama' => $kaprodi->name,
                    'ttd_kaprodi_jabatan' => 'Ketua Program Studi',
                    'ttd_kaprodi_nidn' => $kaprodi->profilDosen?->nidn ?? $kaprodi->profilDosen?->nbm ?? null,
                    'ttd_kaprodi_waktu' => now(),
                    'token_qr_pa' => $tokenQrPa,
                    'token_qr_kaprodi' => $tokenQrKaprodi,
                ]));

                if ($nilaiUpdatePersetujuanPa !== []) {
                    PersetujuanDosenPaYudisium::query()
                        ->where('pengajuan_id', $pengajuan->id)
                        ->update($nilaiUpdatePersetujuanPa);
                }

                if (isset($nilaiUpdatePendaftaran['nilai_ta'])) {
                    $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
                    $snapshot['data_form']['nilai_ta'] = $nilaiUpdatePendaftaran['nilai_ta'];
                    $pengajuan->snapshot_data = $snapshot;
                    $pengajuan->save();
                }

                if ($perubahanNilai !== []) {
                    $ringkasPerubahan = collect($perubahanNilai)
                        ->map(fn (array $v, string $k): string => strtoupper(str_replace('_', ' ', $k)).': '.($v['lama'] ?? '-').' → '.($v['baru'] ?? '-'))
                        ->implode('; ');

                    AuditLog::catat('koreksi_nilai_yudisium_kaprodi', 'pengajuan', (string) $pengajuan->id, [
                        'perubahan' => $perubahanNilai,
                        'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                        'kaprodi_id' => $kaprodi->id,
                    ], $kaprodi);

                    $this->catatLinimasa(
                        $pengajuan,
                        $kaprodi,
                        'Koreksi Nilai Yudisium oleh Kaprodi',
                        "Nilai dikoreksi Kaprodi sebelum pengesahan: {$ringkasPerubahan}."
                    );
                }

                $this->catatLinimasa(
                    $pengajuan,
                    $kaprodi,
                    'Keputusan Kaprodi: Disetujui → Surat Persetujuan Yudisium terbit otomatis',
                    $catatanBersih !== ''
                        ? $catatanBersih
                        : 'Ketua Program Studi menyetujui dan mengesahkan Surat Persetujuan Yudisium dengan QR Code digital. Berkas masuk otomatis ke daftar persyaratan.'
                );
                AuditLog::catat('keputusan_kaprodi_yudisium', 'pengajuan', (string) $pengajuan->id, [
                    'keputusan' => 'Disetujui',
                    'tahap_berikut' => TahapYudisium::SiapDiajukan->value,
                    'kaprodi_id' => $kaprodi->id,
                    'catatan' => $catatanBersih,
                    'koreksi_nilai' => $perubahanNilai,
                ], $kaprodi);

                $penerbitan ??= app(PenerbitanService::class);
                $penerbitan->terbitkanSuratPersetujuanYudisium(
                    $pengajuan->fresh(['yudisium', 'user.profilMahasiswa.prodi', 'layanan.persyaratan']),
                    $kaprodi,
                    true
                );

                // Jika pengajuan sudah memiliki tiket fakultas dan sebelumnya dikembalikan Admin ke Kaprodi
                // tanpa ada berkas lain yang ditolak, kembalikan langsung ke antrean verifikasi fakultas (Diajukan).
                $adaBerkasDitolak = $pengajuan->statusPersyaratan()
                    ->where('status', StatusPersyaratan::Ditolak->value)
                    ->exists();
                if ($pengajuan->nomor_tiket !== null && $pengajuan->status === StatusPengajuan::PerluRevisi && ! $adaBerkasDitolak) {
                    $statusLamaPengajuan = $pengajuan->status->value;
                    $pengajuan->status = StatusPengajuan::Diajukan;
                    $pengajuan->alasan_penolakan = null;
                    $pengajuan->save();

                    LinimasaPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'status_dari' => $statusLamaPengajuan,
                        'status_ke' => StatusPengajuan::Diajukan->value,
                        'pelaku_id' => $kaprodi->id,
                        'peran_pelaku' => 'dosen',
                        'aksi' => 'Yudisium Kembali ke Antrean Verifikasi Fakultas',
                        'catatan' => 'Surat Persetujuan Yudisium terbaru telah disahkan Kaprodi dan pengajuan masuk kembali ke antrean verifikasi Admin Fakultas.',
                        'created_at' => now(),
                    ]);
                }
            } elseif ($aksi === 'kembalikan_pa') {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::VerifikasiPa->value,
                    'status_pa' => 'Menunggu',
                    'status_kaprodi' => 'Menunggu',
                    'catatan_kaprodi' => $catatanBersih,
                    'ttd_pa_waktu' => null,
                    'token_qr_pa' => null,
                    'ttd_kaprodi_waktu' => null,
                    'token_qr_kaprodi' => null,
                ]);

                PersetujuanDosenPaYudisium::query()
                    ->where('pengajuan_id', $pengajuan->id)
                    ->update([
                        'status' => 'Menunggu',
                        'disetujui_pada' => null,
                    ]);

                $this->catatLinimasa(
                    $pengajuan,
                    $kaprodi,
                    'Keputusan Kaprodi: Dikembalikan ke Dosen PA untuk pemeriksaan ulang',
                    $catatanBersih
                );
                AuditLog::catat('keputusan_kaprodi_yudisium', 'pengajuan', (string) $pengajuan->id, [
                    'keputusan' => 'DikembalikanKePa',
                    'tahap_berikut' => TahapYudisium::VerifikasiPa->value,
                    'catatan' => $catatanBersih,
                ], $kaprodi);
            } else {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::RevisiMahasiswa->value,
                    'status_kaprodi' => 'Ditolak',
                    'catatan_kaprodi' => $catatanBersih,
                    'ttd_kaprodi_waktu' => null,
                    'token_qr_kaprodi' => null,
                ]);
                app(BerkasService::class)->tandaiBerkasPengajuanDikembalikan($pengajuan);

                $this->catatLinimasa(
                    $pengajuan,
                    $kaprodi,
                    'Keputusan Kaprodi: Dikembalikan ke Mahasiswa (perlu revisi)',
                    $catatanBersih
                );
                AuditLog::catat('keputusan_kaprodi_yudisium', 'pengajuan', (string) $pengajuan->id, [
                    'keputusan' => 'Ditolak',
                    'tahap_berikut' => TahapYudisium::RevisiMahasiswa->value,
                    'catatan' => $catatanBersih,
                ], $kaprodi);
            }

            return $pendaftaran->fresh();
        });

        LencanaMenu::bersihkanDosen((int) $kaprodiProdi->id);
        LencanaMenu::bersihkanDosen((int) $kaprodi->id);
        LencanaMenu::bersihkanDosen((int) $pendaftaran->dosen_pa_id);
        LencanaMenu::bersihkanMahasiswa((int) $pengajuan->user_id);

        $pengajuanFresh = $pengajuan->fresh(['user.profilMahasiswa', 'yudisium']);
        $mahasiswa = $pengajuanFresh?->user;

        if ($aksi === 'kembalikan_pa') {
            $dosenPa = $pendaftaran->dosenPa;
            if ($dosenPa) {
                $dosenPa->notify(new YudisiumMenungguPa($pengajuanFresh, $catatanBersih));
            }
            if ($mahasiswa) {
                $mahasiswa->notify(new YudisiumKeputusanKaprodi(
                    $pengajuanFresh,
                    false,
                    "Data yudisium dikembalikan ke Dosen PA oleh Ketua Program Studi: {$catatanBersih}"
                ));
            }
        } elseif ($mahasiswa) {
            $mahasiswa->notify(new YudisiumKeputusanKaprodi(
                $pengajuanFresh,
                $aksi === 'setujui',
                $catatanBersih !== '' ? $catatanBersih : null
            ));
        }

        return $hasil;
    }

    /**
     * Kembalikan pengajuan yudisium dari Admin Fakultas / Dekan / Super Admin ke Ketua Program Studi
     * untuk verifikasi atau koreksi nilai (IPK Riil / SKS Riil / Nilai TA).
     * Otomatis membatalkan Surat Persetujuan Yudisium (SPY) lama sehingga QR lama tidak lagi sah.
     */
    public function kembalikanKeKaprodi(Pengajuan $pengajuan, User $pejabat, string $alasan): PendaftaranYudisium
    {
        if (! $pejabat->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Admin Fakultas, Dekan, atau Super Admin yang berwenang mengembalikan yudisium ke Kaprodi.');
        }

        $alasanBersih = trim($alasan);
        if (mb_strlen($alasanBersih) < 5) {
            throw ValidationException::withMessages([
                'alasan_pengembalian' => 'Alasan pengembalian ke Kaprodi wajib diisi minimal 5 karakter.',
            ]);
        }

        $pengajuan->loadMissing(['layanan', 'yudisium.dokumenPersetujuan', 'user.profilMahasiswa']);
        if ($pengajuan->layanan?->kode !== self::KODE_LAYANAN_YUDISIUM && $pengajuan->layanan?->slug !== 'yudisium') {
            throw ValidationException::withMessages([
                'yudisium' => 'Aksi pengembalian ke Kaprodi hanya berlaku untuk layanan Pendaftaran Yudisium.',
            ]);
        }

        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data pendaftaran yudisium tidak ditemukan.',
            ]);
        }

        if (in_array($pengajuan->status, [
            StatusPengajuan::Diterbitkan,
            StatusPengajuan::Selesai,
            StatusPengajuan::Ditolak,
            StatusPengajuan::Dibatalkan,
        ], true) || $pengajuan->dokumenSah()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan yudisium yang sudah diterbitkan SKL atau berstatus akhir tidak dapat dikembalikan ke Kaprodi.',
            ]);
        }

        if ($pendaftaran->tahap !== TahapYudisium::SiapDiajukan && $pendaftaran->status_kaprodi !== 'Disetujui') {
            throw ValidationException::withMessages([
                'tahap' => 'Pengajuan yudisium belum disetujui Ketua Program Studi sehingga belum dapat dikembalikan dari tahap fakultas.',
            ]);
        }

        $kaprodiProdi = $this->pastikanKaprodiTersedia($pengajuan);
        $peranPelaku = $this->kodePeranStaf($pejabat);

        $hasil = DB::transaction(function () use ($pengajuan, $pendaftaran, $pejabat, $kaprodiProdi, $alasanBersih, $peranPelaku): PendaftaranYudisium {
            // 1. Batalkan seluruh dokumen Surat Persetujuan Yudisium (SPY) yang sebelumnya sah agar QR lama tidak berlaku
            $dokumenSpyDibatalkanIds = Dokumen::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('status', StatusDokumen::Sah->value)
                ->where(function ($query): void {
                    $query->where('kode_surat', KodeSurat::SPY->value)
                        ->orWhere('jenis_dokumen', Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM)
                        ->orWhere('nomor_surat', 'like', 'FORM-PERSETUJUAN-YUDISIUM%');
                })
                ->pluck('id')
                ->all();

            if ($dokumenSpyDibatalkanIds !== []) {
                Dokumen::query()
                    ->whereIn('id', $dokumenSpyDibatalkanIds)
                    ->update([
                        'status' => StatusDokumen::Dibatalkan->value,
                        'dibatalkan_oleh' => $pejabat->id,
                        'dibatalkan_pada' => now(),
                        'alasan_pembatalan' => "Dikembalikan ke Kaprodi untuk pemeriksaan/koreksi nilai yudisium: {$alasanBersih}",
                    ]);
            }

            // 2. Nonaktifkan berkas SPY lama pada slot persyaratan
            $syaratSurat = $this->persyaratanSuratPersetujuan($pengajuan->layanan);
            Berkas::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('aktif', true)
                ->when(
                    $syaratSurat !== null,
                    fn ($query) => $query->where('persyaratan_id', $syaratSurat->id),
                    fn ($query) => $query->where('metadata->otomatis_surat_persetujuan_yudisium', true)
                )
                ->update(['aktif' => false]);

            // 3. Kembalikan tahap yudisium ke MenungguKaprodi & bersihkan pengesahan Kaprodi serta draf kelulusan Admin
            $pendaftaran->update([
                'tahap' => TahapYudisium::MenungguKaprodi->value,
                'status_kaprodi' => 'Menunggu',
                'catatan_kaprodi' => "Dikembalikan oleh {$pejabat->name}: {$alasanBersih}",
                'ttd_kaprodi_nama' => null,
                'ttd_kaprodi_jabatan' => null,
                'ttd_kaprodi_nidn' => null,
                'ttd_kaprodi_waktu' => null,
                'token_qr_kaprodi' => null,
                'dokumen_persetujuan_id' => null,
                'ipk_kumulatif' => null,
                'total_sks_lulus' => null,
                'tanggal_lulus' => null,
            ]);

            // 4. Kembalikan status pengajuan ke Perlu Revisi (bila sudah masuk fakultas) dan bersihkan draf angka kelulusan di snapshot
            $statusDari = $pengajuan->status->value;
            $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
            if (isset($snapshot['data_form']) && is_array($snapshot['data_form'])) {
                unset($snapshot['data_form']['ipk'], $snapshot['data_form']['total_sks'], $snapshot['data_form']['tanggal_lulus']);
                $pengajuan->snapshot_data = $snapshot;
            }

            if (in_array($pengajuan->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi, StatusPengajuan::Disetujui], true)) {
                $pengajuan->status = StatusPengajuan::PerluRevisi;
                $pengajuan->alasan_penolakan = "Pengajuan yudisium dikembalikan ke Ketua Program Studi untuk pemeriksaan/koreksi nilai: {$alasanBersih}";
                $pengajuan->diproses_oleh = null;
                $pengajuan->diproses_pada = null;
                $pengajuan->disetujui_oleh = null;
                $pengajuan->disetujui_pada = null;
            }
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $statusDari,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $pejabat->id,
                'peran_pelaku' => $peranPelaku,
                'aksi' => 'Yudisium Dikembalikan ke Kaprodi',
                'catatan' => "Surat Persetujuan Yudisium sebelumnya dibatalkan otomatis dan dikembalikan ke Kaprodi untuk pemeriksaan/koreksi nilai. Alasan: {$alasanBersih}",
                'created_at' => now(),
            ]);

            AuditLog::catat('kembalikan_yudisium_ke_kaprodi', 'pengajuan', (string) $pengajuan->id, [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'alasan' => $alasanBersih,
                'dokumen_spy_dibatalkan_ids' => $dokumenSpyDibatalkanIds,
                'kaprodi_id' => $kaprodiProdi->id,
            ], $pejabat);

            return $pendaftaran->fresh();
        });

        LencanaMenu::bersihkanDosen((int) $kaprodiProdi->id);
        LencanaMenu::bersihkanDosen((int) $pendaftaran->dosen_pa_id);
        LencanaMenu::bersihkanMahasiswa((int) $pengajuan->user_id);
        LencanaMenu::bersihkanAdmin((int) $pejabat->id);

        $pengajuanFresh = $pengajuan->fresh(['user.profilMahasiswa', 'yudisium']);
        $kaprodiProdi->notify(new YudisiumMenungguKaprodi($pengajuanFresh, $alasanBersih));

        if ($pengajuanFresh?->user) {
            $pengajuanFresh->user->notify(new PerluRevisi(
                $pengajuanFresh,
                "Pengajuan yudisium Anda dikembalikan oleh Fakultas ke Ketua Program Studi untuk pemeriksaan/koreksi nilai: {$alasanBersih}"
            ));
        }

        return $hasil;
    }

    private function kodePeranStaf(User $user): string
    {
        if ($user->punyaPeran(PeranKode::Dekan)) {
            return PeranKode::Dekan->value;
        }

        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return PeranKode::SuperAdmin->value;
        }

        return PeranKode::AdminFakultas->value;
    }

    /** @param  array<string, mixed>  $checklist */
    private function sinkronChecklistKePendaftaran(PendaftaranYudisium $pendaftaran, array $checklist): void
    {
        $bool = fn (string $k) => (bool) ($checklist[$k] ?? false);

        $pendaftaran->update([
            'syarat_sks_lengkap' => $bool('syarat_sks_lengkap'),
            'syarat_bebas_tunggakan' => $bool('syarat_bebas_tunggakan'),
            'syarat_nilai_lengkap' => $bool('syarat_nilai_lengkap'),
            'syarat_naskah_skripsi' => $bool('syarat_naskah_skripsi'),
            'syarat_rekomendasi_kelulusan' => $bool('syarat_rekomendasi_kelulusan'),
            'syarat_tidak_ada_de' => $bool('syarat_tidak_ada_de'),
            'syarat_keuangan_lunas' => $bool('syarat_keuangan_lunas'),
            'ipk_riil' => $checklist['ipk_riil'] ?? $pendaftaran->ipk_riil,
            'sks_riil' => $checklist['sks_riil'] ?? $pendaftaran->sks_riil,
            'kurikulum_universitas' => $bool('kurikulum_universitas'),
            'kurikulum_fakultas' => $bool('kurikulum_fakultas'),
            'kurikulum_prodi' => $bool('kurikulum_prodi'),
            'kurikulum_peminatan' => $bool('kurikulum_peminatan'),
            'kurikulum_pilihan' => $bool('kurikulum_pilihan'),
            'kurikulum_pkl_ppl_magang' => $bool('kurikulum_pkl_ppl_magang'),
        ]);
    }

    private function ringkasCatatanRevisiPa(Pengajuan $pengajuan): string
    {
        $items = PenilaianPersyaratanPa::query()
            ->with('persyaratan')
            ->where('pengajuan_id', $pengajuan->id)
            ->where('status', StatusPersyaratan::Ditolak->value)
            ->get();

        if ($items->isEmpty()) {
            return 'Mohon perbaiki berkas yudisium sesuai catatan Dosen PA.';
        }

        return "Mohon perbaiki berkas berikut:\n".$items->values()->map(function ($item, $idx) {
            $nama = $item->persyaratan?->nama_persyaratan ?? 'Berkas';
            $catatan = trim((string) ($item->catatan ?? '')) ?: 'Perlu diperbaiki.';

            return ($idx + 1).'. '.$nama.': '.$catatan;
        })->implode("\n");
    }

    private function simpanChecklistPa(Pengajuan $pengajuan, PendaftaranYudisium $pendaftaran, User $pa, array $checklist, bool $setujui, ?string $catatan): PersetujuanDosenPaYudisium
    {
        $bool = function (string $k) use (&$checklist): bool {
            return (bool) ($checklist[$k] ?? false);
        };

        if ($setujui) {
            foreach (['syarat_tidak_ada_de', 'syarat_keuangan_lunas', 'kurikulum_universitas', 'kurikulum_fakultas', 'kurikulum_prodi', 'kurikulum_peminatan', 'kurikulum_pilihan', 'kurikulum_pkl_ppl_magang'] as $k) {
                if (! $bool($k)) {
                    throw ValidationException::withMessages(['checklist' => 'Seluruh butir Surat Persetujuan Yudisium wajib dicentang sebelum disetujui.']);
                }
            }
            if (($checklist['ipk_riil'] ?? null) === null || $checklist['ipk_riil'] === '' || ($checklist['sks_riil'] ?? null) === null || $checklist['sks_riil'] === '') {
                throw ValidationException::withMessages(['angka_riil' => 'IPK dan SKS riil wajib diisi untuk Surat Persetujuan Yudisium.']);
            }
            $checklist['syarat_sks_lengkap'] = true;
            $checklist['syarat_bebas_tunggakan'] = $bool('syarat_keuangan_lunas');
            $checklist['syarat_nilai_lengkap'] = $bool('syarat_tidak_ada_de');
            $checklist['syarat_naskah_skripsi'] = true;
            $checklist['syarat_rekomendasi_kelulusan'] = true;
        }

        if (array_key_exists('ipk_riil', $checklist) && $checklist['ipk_riil'] !== null && $checklist['ipk_riil'] !== '') {
            $pesanIpk = KolomLayanan::pesanGalatIpk($checklist['ipk_riil'], 'IPK Riil', 2.0, 4.0);
            if ($pesanIpk !== null) {
                throw ValidationException::withMessages(['ipk_riil' => $pesanIpk]);
            }
        }

        if (array_key_exists('sks_riil', $checklist) && $checklist['sks_riil'] !== null && $checklist['sks_riil'] !== '') {
            $sksRiil = (int) $checklist['sks_riil'];
            if ($sksRiil < 144) {
                throw ValidationException::withMessages(['sks_riil' => 'SKS Riil minimal 144 SKS sesuai syarat kelulusan.']);
            }
            if ($sksRiil > 250) {
                throw ValidationException::withMessages(['sks_riil' => 'SKS Riil tidak boleh melebihi 250 SKS.']);
            }
        }

        return PersetujuanDosenPaYudisium::updateOrCreate(
            ['pengajuan_id' => $pengajuan->id],
            [
                'dosen_id' => $pa->id,
                'syarat_sks_lengkap' => $bool('syarat_sks_lengkap'),
                'syarat_bebas_tunggakan' => $bool('syarat_bebas_tunggakan'),
                'syarat_nilai_lengkap' => $bool('syarat_nilai_lengkap'),
                'syarat_naskah_skripsi' => $bool('syarat_naskah_skripsi'),
                'syarat_rekomendasi_kelulusan' => $bool('syarat_rekomendasi_kelulusan'),
                'syarat_tidak_ada_de' => $bool('syarat_tidak_ada_de'),
                'syarat_keuangan_lunas' => $bool('syarat_keuangan_lunas'),
                'ipk_riil' => $checklist['ipk_riil'] ?? $pendaftaran->ipk_riil,
                'sks_riil' => $checklist['sks_riil'] ?? $pendaftaran->sks_riil,
                'kurikulum_universitas' => $bool('kurikulum_universitas'),
                'kurikulum_fakultas' => $bool('kurikulum_fakultas'),
                'kurikulum_prodi' => $bool('kurikulum_prodi'),
                'kurikulum_peminatan' => $bool('kurikulum_peminatan'),
                'kurikulum_pilihan' => $bool('kurikulum_pilihan'),
                'kurikulum_pkl_ppl_magang' => $bool('kurikulum_pkl_ppl_magang'),
                'status' => $setujui ? 'Disetujui' : 'Ditolak',
                'catatan' => $catatan,
                'disetujui_pada' => $setujui ? now() : null,
            ]
        );
    }

    /** Daftar nama persyaratan yang belum dinilai PA. */
    public function berkasMenungguPenilaian(Pengajuan $pengajuan): array
    {
        $slotAktifId = $pengajuan->layanan->persyaratan()->where('is_active', true)->pluck('id')->all();
        $dinilai = PenilaianPersyaratanPa::query()->where('pengajuan_id', $pengajuan->id)->whereIn('status', [StatusPersyaratan::Sesuai->value, StatusPersyaratan::Ditolak->value])->pluck('persyaratan_id')->all();
        $penilaianIds = array_map(fn ($v) => (int) $v, $dinilai);

        return PersyaratanLayanan::query()
            ->whereIn('id', $slotAktifId)
            ->orderBy('urutan')
            ->get()
            ->filter(function ($p) use ($penilaianIds) {
                if ($p->kode_slot === 'bukti_upload_repositori') {
                    return false;
                }
                if (in_array((int) $p->id, $penilaianIds, true)) {
                    return false;
                }

                return true;
            })
            ->map(fn ($p) => $p->nama_persyaratan)
            ->all();
    }

    private function catatLinimasa(Pengajuan $pengajuan, User $pelaku, string $aksi, ?string $catatan): void
    {
        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $pelaku->id,
            'peran_pelaku' => 'dosen',
            'aksi' => $aksi,
            'catatan' => $catatan,
            'created_at' => now(),
        ]);
    }

    /** Pilih pengajuan Turnitin (layanan 13) secara manual oleh mahasiswa. */
    public function pilihTurnitin(Pengajuan $pengajuanYudisium, User $pemohon, string $pengajuanTurnitinId): PendaftaranYudisium
    {
        if ((int) $pengajuanYudisium->user_id !== (int) $pemohon->id) {
            throw new AuthorizationException('Anda tidak berwenang mengubah bukti Turnitin pada pengajuan yudisium ini.');
        }

        $pendaftaran = $pengajuanYudisium->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        $tahapVal = $pendaftaran->tahap instanceof TahapYudisium ? $pendaftaran->tahap->value : (string) ($pendaftaran->tahap ?? TahapYudisium::Persiapan->value);
        $tahap = TahapYudisium::tryFrom($tahapVal) ?? TahapYudisium::Persiapan;
        if ($tahap !== TahapYudisium::Persiapan) {
            throw ValidationException::withMessages(['tahap' => 'Pilihan Turnitin hanya dapat diubah pada tahap Persiapan sebelum dikirim ke Dosen PA.']);
        }

        $pilihan = $pengajuanYudisium->user_id === $pemohon->id
            ? $this->daftarTurnitinPilihan($pemohon, (string) ($pendaftaran->judul_skripsi_id ?? ''))[0] ?? null
            : null;

        $kandidat = Pengajuan::query()->where('id', $pengajuanTurnitinId)->where('user_id', $pemohon->id)
            ->whereHas('layanan', fn ($q) => $q->where('kode', '13'))
            ->whereIn('status', [StatusPengajuan::Diterbitkan->value, StatusPengajuan::Selesai->value])
            ->first();

        if (! $kandidat) {
            throw ValidationException::withMessages(['pengajuan_turnitin_id' => 'Pengajuan Turnitin tidak ditemukan atau belum diterbitkan.']);
        }
        $statusKelolosan = data_get($kandidat->snapshot_data, 'hasil_turnitin.status_kelolosan');
        $dokumen = $kandidat->dokumen instanceof Collection ? $kandidat->dokumen->first() : $kandidat->dokumen;
        if ($statusKelolosan !== 'LOLOS') {
            throw ValidationException::withMessages(['pengajuan_turnitin_id' => 'Bukti Turnitin harus sudah lolos cek similaritas.']);
        }
        if ($dokumen && $dokumen->status === 'Dibatalkan') {
            throw ValidationException::withMessages(['pengajuan_turnitin_id' => 'Dokumen Turnitin telah dibatalkan.']);
        }

        $judulDokumen = (string) (data_get($kandidat->snapshot_data, 'data_form.judul_dokumen') ?? $kandidat->judul_dokumen ?? '');
        $peringatanJudul = ($pendaftaran->judul_skripsi_id ?? '') !== '' && $judulDokumen !== '' && strtolower(trim((string) $pendaftaran->judul_skripsi_id)) !== strtolower(trim($judulDokumen));
        if ($peringatanJudul) {
            AuditLog::catat('peringatan_judul_turnitin_yudisium', 'pengajuan', (string) $pengajuanYudisium->id, ['judul_yudisium' => $pendaftaran->judul_skripsi_id, 'judul_turnitin' => $judulDokumen], $pemohon);
        }

        $pendaftaran->update(['pengajuan_turnitin_id' => $kandidat->id]);

        $this->catatLinimasa($pengajuanYudisium, $pemohon, 'Pilih Bukti Turnitin Layanan 13', 'Pengajuan Turnitin terpilih sebagai bukti yudisium.');

        return $pendaftaran->fresh();
    }

    /**
     * Verifikasi Surat Persetujuan Yudisium oleh Dosen PA (portal privat).
     */
    public function verifikasiForm06(
        Pengajuan $pengajuan,
        User $dosenPa,
        array $checklist,
        bool $setujui,
        ?string $catatan = null
    ): PersetujuanDosenPaYudisium {
        $pendaftaran = $pengajuan->yudisium;

        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data pendaftaran yudisium tidak ditemukan.',
            ]);
        }

        $tahapLegacy = ($pendaftaran->tahap ?? TahapYudisium::Persiapan) === TahapYudisium::Persiapan;
        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            throw ValidationException::withMessages([
                'status' => "Pengajuan yudisium dengan status '{$pengajuan->status->value}' tidak dapat diverifikasi pada Surat Persetujuan Yudisium.",
            ]);
        }

        // Pastikan hanya Dosen PA bersangkutan yang berhak memverifikasi Surat Persetujuan Yudisium
        if ($dosenPa->id !== (int) $pendaftaran->dosen_pa_id && ! $dosenPa->punyaPeran([PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Dosen PA pembimbing akademik yang berwenang mengisi Surat Persetujuan Yudisium yudisium.');
        }

        if (! $tahapLegacy) {
            throw ValidationException::withMessages([
                'tahap' => 'Pengajuan sedang dalam tahap Persiapan. Gunakan alur verifikasi bertingkat (Kirim ke PA) untuk pengajuan yudisium.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $dosenPa, $checklist, $setujui, $catatan) {
            $sksLengkap = (bool) ($checklist['syarat_sks_lengkap'] ?? false);
            $bebasTunggakan = (bool) ($checklist['syarat_bebas_tunggakan'] ?? false);
            $nilaiLengkap = (bool) ($checklist['syarat_nilai_lengkap'] ?? false);
            $naskahSkripsi = (bool) ($checklist['syarat_naskah_skripsi'] ?? false);
            $rekomendasi = (bool) ($checklist['syarat_rekomendasi_kelulusan'] ?? false);

            if ($setujui) {
                // Semua 5 poin wajib terpenuhi
                if (! ($sksLengkap && $bebasTunggakan && $nilaiLengkap && $naskahSkripsi && $rekomendasi)) {
                    throw ValidationException::withMessages([
                        'checklist' => 'Seluruh 5 butir persyaratan Surat Persetujuan Yudisium wajib dipenuhi untuk menyetujui rekomendasi yudisium.',
                    ]);
                }
                $statusStr = 'Disetujui';
            } else {
                $statusStr = 'Ditolak';
            }

            $persetujuan = PersetujuanDosenPaYudisium::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id],
                [
                    'dosen_id' => $dosenPa->id,
                    'syarat_sks_lengkap' => $sksLengkap,
                    'syarat_bebas_tunggakan' => $bebasTunggakan,
                    'syarat_nilai_lengkap' => $nilaiLengkap,
                    'syarat_naskah_skripsi' => $naskahSkripsi,
                    'syarat_rekomendasi_kelulusan' => $rekomendasi,
                    'status' => $statusStr,
                    'catatan' => $catatan,
                    'disetujui_pada' => $setujui ? now() : null,
                ]
            );

            $pendaftaran->update([
                'syarat_sks_lengkap' => $sksLengkap,
                'syarat_bebas_tunggakan' => $bebasTunggakan,
                'syarat_nilai_lengkap' => $nilaiLengkap,
                'syarat_naskah_skripsi' => $naskahSkripsi,
                'syarat_rekomendasi_kelulusan' => $rekomendasi,
                'status_pa' => $statusStr,
                'catatan_pa' => $catatan,
                'diverifikasi_pa_pada' => now(),
            ]);

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $dosenPa->id,
                'peran_pelaku' => 'dosen',
                'aksi' => 'Verifikasi Surat Persetujuan Yudisium Dosen PA: '.$statusStr,
                'catatan' => $catatan ?? "Surat Persetujuan Yudisium telah diverifikasi oleh {$dosenPa->name}.",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'verifikasi_form_06_dosen_pa',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'status' => $statusStr,
                    'dosen_id' => $dosenPa->id,
                    'checklist' => $checklist,
                ],
                $dosenPa
            );

            return $persetujuan;
        });
    }

    /**
     * Input manual kelulusan oleh Admin Fakultas setelah sidang yudisium.
     */
    public function inputManualKelulusanAdmin(
        Pengajuan $pengajuan,
        User $admin,
        float $ipk,
        int $totalSks,
        string $tanggalLulus
    ): PendaftaranYudisium {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Admin Fakultas atau Dekan yang berwenang memasukkan nilai kelulusan.');
        }

        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data yudisium pengajuan tidak ditemukan.',
            ]);
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            throw ValidationException::withMessages([
                'status' => "Nilai kelulusan tidak dapat diinput pada pengajuan berstatus '{$pengajuan->status->value}'.",
            ]);
        }

        // Validasi Dosen PA sudah menyetujui
        if ($pendaftaran->status_pa !== 'Disetujui') {
            throw ValidationException::withMessages([
                'dosen_pa' => 'Kelulusan yudisium belum dapat diproses sebelum disetujui Dosen PA pada Surat Persetujuan Yudisium.',
            ]);
        }

        // Validasi Kaprodi sudah menyetujui pada alur yudisium modern
        $tahapPendaftaran = $pendaftaran->tahap instanceof TahapYudisium
            ? $pendaftaran->tahap
            : (TahapYudisium::tryFrom((string) ($pendaftaran->tahap ?? '')) ?? TahapYudisium::Persiapan);

        if ($tahapPendaftaran !== TahapYudisium::Persiapan && $pendaftaran->status_kaprodi !== 'Disetujui') {
            throw ValidationException::withMessages([
                'kaprodi' => 'Kelulusan yudisium belum dapat diproses sebelum diverifikasi dan disetujui Ketua Program Studi (Kaprodi).',
            ]);
        }

        // Validasi IPK: 2.00 s.d. 4.00
        if ($ipk < 2.00 || $ipk > 4.00) {
            throw ValidationException::withMessages([
                'ipk' => 'Nilai IPK Kumulatif harus berada pada rentang 2.00 sampai dengan 4.00.',
            ]);
        }

        // Validasi SKS minimal 144
        if ($totalSks < 144) {
            throw ValidationException::withMessages([
                'total_sks' => 'Total SKS kelulusan program sarjana minimal 144 SKS.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $admin, $ipk, $totalSks, $tanggalLulus) {
            $pendaftaran->update([
                'ipk_kumulatif' => $ipk,
                'total_sks_lulus' => $totalSks,
                'tanggal_lulus' => $tanggalLulus,
            ]);

            // Sinkronkan ke snapshot data pengajuan
            $statusDari = $pengajuan->status->value;
            $snapshot = $pengajuan->snapshot_data ?? [];
            $snapshot['data_form']['ipk'] = $ipk;
            $snapshot['data_form']['total_sks'] = $totalSks;
            $snapshot['data_form']['tanggal_lulus'] = $tanggalLulus;
            $pengajuan->snapshot_data = $snapshot;
            $pengajuan->status = StatusPengajuan::Disetujui;
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $statusDari,
                'status_ke' => StatusPengajuan::Disetujui->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => $this->kodePeranStaf($admin),
                'aksi' => 'Input Kelulusan & Persetujuan Yudisium',
                'catatan' => "IPK: {$ipk}, SKS: {$totalSks}, Tanggal Lulus: {$tanggalLulus}.",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'input_kelulusan_yudisium',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'ipk' => $ipk,
                    'total_sks' => $totalSks,
                    'tanggal_lulus' => $tanggalLulus,
                ],
                $admin
            );

            return $pendaftaran;
        });
    }

    /**
     * Tandai seluruh persyaratan berkas pemohon pada pengajuan yudisium sebagai Sesuai.
     */
    public function tandaiPersyaratanYudisiumSesuai(Pengajuan $pengajuan, User $admin): void
    {
        $pengajuan->loadMissing('layanan.persyaratan');

        foreach ($pengajuan->layanan?->persyaratan ?? [] as $syarat) {
            if ($syarat->kelas_berkas === KelasBerkas::Admin) {
                continue;
            }

            StatusPersyaratanPengajuan::updateOrCreate(
                [
                    'pengajuan_id' => $pengajuan->id,
                    'persyaratan_id' => $syarat->id,
                ],
                [
                    'status' => StatusPersyaratan::Sesuai,
                    'catatan_revisi' => null,
                    'diverifikasi_oleh' => $admin->id,
                    'diverifikasi_pada' => now(),
                ]
            );
        }
    }

    /**
     * Simpan data kelulusan resmi, setujui seluruh berkas persyaratan, dan terbitkan SKL secara atomik (1 langkah).
     *
     * @return array{pendaftaran: PendaftaranYudisium, dokumen: Dokumen}
     */
    public function simpanDanTerbitkanSkl(
        Pengajuan $pengajuan,
        User $admin,
        float $ipk,
        int $totalSks,
        string $tanggalLulus,
        ?PenerbitanService $penerbitanService = null
    ): array {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Admin Fakultas, Dekan, atau Super Admin yang berwenang menyetujui dan menerbitkan SKL.');
        }

        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data yudisium pengajuan tidak ditemukan.',
            ]);
        }

        if ($pendaftaran->status_pa !== 'Disetujui') {
            throw ValidationException::withMessages([
                'dosen_pa' => 'Penerbitan SKL tidak dapat diproses sebelum Dosen PA menyetujui Surat Persetujuan Yudisium.',
            ]);
        }

        if ($pendaftaran->status_kaprodi !== 'Disetujui') {
            throw ValidationException::withMessages([
                'yudisium' => 'Penerbitan SKL tidak dapat diproses sebelum Ketua Program Studi menyetujui Surat Persetujuan Yudisium.',
            ]);
        }

        $penerbitanService ??= app(PenerbitanService::class);

        $hasil = DB::transaction(function () use ($pengajuan, $admin, $ipk, $totalSks, $tanggalLulus, $penerbitanService) {
            $pendaftaranTersimpan = $this->inputManualKelulusanAdmin($pengajuan, $admin, $ipk, $totalSks, $tanggalLulus);

            $pengajuan->refresh();
            $pengajuan->disetujui_oleh = $pengajuan->disetujui_oleh ?? $admin->id;
            $pengajuan->disetujui_pada = $pengajuan->disetujui_pada ?? now();
            $pengajuan->save();

            $this->tandaiPersyaratanYudisiumSesuai($pengajuan, $admin);

            app(PembayaranLayananService::class)->sinkronkanVerifikasiOtomatisDariPengajuan($pengajuan->fresh(), $admin);

            $dokumen = $penerbitanService->terbitkan($pengajuan->fresh(), $admin);

            return [
                'pendaftaran' => $pendaftaranTersimpan->fresh(),
                'dokumen' => $dokumen,
            ];
        });

        LencanaMenu::bersihkanStafAdministrasi();
        if ($pengajuan->user) {
            LencanaMenu::bersihkanUntukUser($pengajuan->user);
        }

        return $hasil;
    }
}
