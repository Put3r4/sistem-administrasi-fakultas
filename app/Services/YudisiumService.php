<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Models\AuditLog;
use App\Models\KolomLayanan;
use App\Models\LinimasaPengajuan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PenilaianPersyaratanPa;
use App\Models\PersetujuanDosenPaYudisium;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use App\Support\DaftarDosenPilihan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YudisiumService
{
    public const KODE_LAYANAN_YUDISIUM = '15_16';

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

            $ada = PendaftaranYudisium::query()->where('pengajuan_id', $pengajuan->id)->exists();

            $nilai = [
                'dosen_pa_id' => $data['dosen_pa_id'] ?? ($ada ? null : $this->dosenPaDariRelasi($pemohon)),
                'judul_skripsi_id' => $data['judul_skripsi'] ?? $data['judul_skripsi_id'] ?? null,
                'judul_skripsi_en' => $data['judul_skripsi_en'] ?? null,
                'pembimbing_nama' => $this->namaDosenYudisium(array_key_exists('pembimbing_nama', $data) ? $data['pembimbing_nama'] : ($ada ? null : $this->pembimbingTugasAkhirDariRelasi($pemohon))),
                'penguji_1_nama' => $this->namaDosenYudisium($data['penguji_1_nama'] ?? null),
                'penguji_2_nama' => $this->namaDosenYudisium($data['penguji_2_nama'] ?? null),
                'nilai_ta' => $data['nilai_ta'] ?? null,
                'predikat_ta' => $data['predikat_ta'] ?? null,
                'ukuran_toga' => $data['ukuran_toga'] ?? $data['ukuran_jas'] ?? null,
                'pesan_kesan' => $data['pesan_kesan'] ?? null,
            ];

            if ($dariDosen) {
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

            PersetujuanDosenPaYudisium::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id],
                [
                    'dosen_id' => $data['dosen_pa_id'],
                    'status' => 'Menunggu',
                ]
            );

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

        return $id ? (int) $id : null;
    }

    private function pembimbingTugasAkhirDariRelasi(User $pemohon): ?string
    {
        try {
            $relasi = $pemohon->relasiAkademik()->where('jenis', 'pembimbing')->aktif()->first();
            $dosen = $relasi?->dosen()->first();

            return $dosen ? DaftarDosenPilihan::namaUntukArsip($dosen) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Kaprodi Prodi mahasiswa (dari jabatan dosen aktif), null bila belum ada. */
    public function cariKaprodi(Pengajuan $pengajuan): ?User
    {
        $pemohon = $pengajuan->pemohon;
        $prodiId = $pemohon?->profilMahasiswa()->first()?->prodi_id;
        if (! $prodiId) {
            return null;
        }

        $dosen = User::query()
            ->whereHas('jabatanDosen', fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)
                ->where('prodi_id', $prodiId)
                ->where('is_active', true)
                ->where(function ($w) {
                    $w->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                }))
            ->with(['jabatanDosen' => fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)->where('prodi_id', $prodiId)])
            ->first();

        return $dosen;
    }

    public function pengajuanYudisiumAktif(): Collection
    {
        return Pengajuan::query()
            ->whereHas('layanan', fn ($q) => $q->where('kode', self::KODE_LAYANAN_YUDISIUM))
            ->whereHas('yudisium')
            ->with(['pemohon', 'yudisium', 'layanan', 'berkasAktif.persyaratan', 'yudisium.dosenPa', 'yudisium.kaprodi', 'yudisium.pengajuanTurnitin'])
            ->get();
    }

    public function syaratUntukProdi(Pengajuan $pengajuan): ?PersyaratanLayanan
    {
        $layananId = $pengajuan->layanan_id;

        return PersyaratanLayanan::query()
            ->where('layanan_id', $layananId)
            ->where('is_active', true)
            ->orderBy('urutan_tab')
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

    /** Mahasiswa mengirim paket ke Dosen PA untuk diverifikasi satu per satu. */
    public function kirimKePa(Pengajuan $pengajuan, User $pemohon): PendaftaranYudisium
    {
        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        if ($pemohon->id !== $pengajuan->user_id) {
            throw new AuthorizationException('Hanya pemohon yang dapat mengirim berkas ke Dosen PA.');
        }

        $tahapVal = $pendaftaran->tahap instanceof TahapYudisium ? $pendaftaran->tahap->value : (string) ($pendaftaran->tahap ?? TahapYudisium::Persiapan->value);
        $tahap = TahapYudisium::tryFrom($tahapVal) ?? TahapYudisium::Persiapan;
        if ($tahap !== TahapYudisium::Persiapan) {
            throw ValidationException::withMessages(['tahap' => 'Berkas sudah dikirim ke Dosen PA dan sedang diproses.']);
        }

        $dosenPaRelasi = app(RelasiAkademikService::class)->dosenPaAktifMahasiswa($pemohon);
        if (! $dosenPaRelasi) {
            throw ValidationException::withMessages([
                'dosen_pa_id' => 'Anda belum memiliki relasi Dosen PA yang dikonfirmasi. Ajukan relasi Dosen PA terlebih dahulu sebelum mengirim berkas yudisium.',
            ]);
        }
        if ((int) $pendaftaran->dosen_pa_id !== (int) $dosenPaRelasi->id) {
            $pendaftaran->update(['dosen_pa_id' => $dosenPaRelasi->id]);
        }

        // Semua slot aktif yang wajib harus lengkap (Turnitin kini opsional)
        $slotAktif = $pengajuan->layanan->persyaratan()->where('is_active', true)->get();
        $lengkap = $slotAktif->every(function ($p) use ($pengajuan) {
            if ($p->kode_slot === 'bukti_turnitin') {
                return ! $p->wajib || (bool) $pengajuan->yudisium?->pengajuan_turnitin_id;
            }
            if ($p->kode_slot === 'bukti_upload_repositori') {
                return true; // dinonaktifkan
            }
            if (! $p->wajib) {
                return true;
            }

            return $pengajuan->berkasAktif()->where('persyaratan_id', $p->id)->exists();
        });

        if (! $lengkap) {
            throw ValidationException::withMessages(['berkas' => 'Lengkapi dan unggah seluruh berkas persyaratan yudisium sebelum mengirim ke Dosen PA.']);
        }

        // Penilaian lama terhadap berkas lama dibersihkan bila revisi
        PenilaianPersyaratanPa::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->whereIn('status', [StatusPersyaratan::Ditolak->value, StatusPersyaratan::Sesuai->value])
            ->delete();

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $pemohon) {
            $pendaftaran->update([
                'tahap' => TahapYudisium::VerifikasiPa->value,
                'status_pa' => 'Menunggu',
            ]);

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $pemohon->id,
                'peran_pelaku' => 'mahasiswa',
                'aksi' => 'Kirim Berkas Yudisium ke Dosen PA',
                'catatan' => 'Berkas yudisium dikirim untuk diverifikasi satu per satu oleh Dosen PA.',
                'created_at' => now(),
            ]);
            AuditLog::catat('kirim_berkas_yudisium_ke_pa', 'pengajuan', (string) $pengajuan->id, ['tahap' => TahapYudisium::VerifikasiPa->value], $pemohon);

            return $pendaftaran->fresh();
        });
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

        $slotAktif = $pengajuan->layanan->persyaratan()->where('is_active', true)->orderBy('urutan_tab')->get();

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

    /** Keputusan PA (Ya/Tidak) + validasi checklist resmi. */
    public function putusPa(Pengajuan $pengajuan, User $pa, array $checklist, bool $setujui, ?string $catatan = null): PersetujuanDosenPaYudisium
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

        if (! $setujui) {
            $adaRevisi = PenilaianPersyaratanPa::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('status', StatusPersyaratan::Ditolak->value)
                ->exists();
            if (! $adaRevisi) {
                throw ValidationException::withMessages([
                    'penilaian' => 'Tandai minimal satu berkas sebagai Revisi Berkas (dengan catatan) sebelum mengembalikan ke mahasiswa.',
                ]);
            }
            if (trim((string) $catatan) === '') {
                $catatan = $this->ringkasCatatanRevisiPa($pengajuan);
            }
        }

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $pa, $checklist, $setujui, $catatan) {
            if ($setujui) {
                $this->tandaiSemuaBerkasPaSesuai($pengajuan, $pa);
            }

            $persetujuan = $this->simpanChecklistPa($pengajuan, $pendaftaran, $pa, $checklist, $setujui, $catatan);

            if ($setujui) {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::MenungguKaprodi->value,
                    'status_pa' => 'Disetujui',
                    'ttd_pa_nama' => $pa->name,
                    'ttd_pa_jabatan' => 'Dosen Pembimbing Akademik',
                    'ttd_pa_nidn' => $pa->profilDosen?->nidn ?? $pa->profilDosen?->nbm ?? null,
                    'ttd_pa_waktu' => now(),
                ]);
                $this->catatLinimasa($pengajuan, $pa, 'Keputusan PA: Disetujui → diteruskan ke Kaprodi', $catatan ?? 'Dosen PA menyetujui berkas mahasiswa. Semua berkas ditandai Sesuai. Paket diteruskan ke Kaprodi.');
                AuditLog::catat('keputusan_pa_yudisium', 'pengajuan', (string) $pengajuan->id, ['keputusan' => 'Disetujui', 'checklist' => $checklist], $pa);
            } else {
                $pendaftaran->update([
                    'tahap' => TahapYudisium::RevisiMahasiswa->value,
                    'status_pa' => 'Ditolak',
                    'catatan_pa' => $catatan,
                    'diverifikasi_pa_pada' => now(),
                ]);
                $this->catatLinimasa($pengajuan, $pa, 'Keputusan PA: Ditolak (perlu revisi)', $catatan);
                AuditLog::catat('keputusan_pa_yudisium', 'pengajuan', (string) $pengajuan->id, ['keputusan' => 'Ditolak', 'checklist' => $checklist, 'catatan' => $catatan], $pa);
            }

            return $persetujuan;
        });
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
        $bool = fn (string $k) => (bool) ($checklist[$k] ?? false);

        if ($setujui) {
            $wajib = ['syarat_sks_lengkap', 'syarat_bebas_tunggakan', 'syarat_nilai_lengkap', 'syarat_naskah_skripsi', 'syarat_rekomendasi_kelulusan'];
            foreach ($wajib as $k) {
                if (! $bool($k)) {
                    throw ValidationException::withMessages(['checklist' => 'Seluruh 5 butir persyaratan Form 06 wajib dipenuhi untuk menyetujui yudisium.']);
                }
            }
            foreach (['syarat_tidak_ada_de', 'syarat_keuangan_lunas', 'kurikulum_universitas', 'kurikulum_fakultas', 'kurikulum_prodi', 'kurikulum_peminatan', 'kurikulum_pilihan', 'kurikulum_pkl_ppl_magang'] as $k) {
                if (! $bool($k)) {
                    throw ValidationException::withMessages(['checklist' => "Butir '{$k}' wajib dipenuhi pada persetujuan resmi PA."]);
                }
            }
            if (($checklist['ipk_riil'] ?? null) === null || ($checklist['sks_riil'] ?? null) === null) {
                throw ValidationException::withMessages(['angka_riil' => 'IPK dan SKS riil wajib diisi untuk persetujuan PA.']);
            }
        }

        if (array_key_exists('ipk_riil', $checklist) && $checklist['ipk_riil'] !== null && $checklist['ipk_riil'] !== '') {
            $pesanIpk = KolomLayanan::pesanGalatIpk($checklist['ipk_riil'], 'IPK Riil', 2.0, 4.0);
            if ($pesanIpk !== null) {
                throw ValidationException::withMessages(['ipk_riil' => $pesanIpk]);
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
            ->orderBy('urutan_tab')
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

    /** Keputusan Kaprodi (Ya/Tidak) — terbitkan PDF Surat Persetujuan bila Ya. */
    public function putusKaprodi(Pengajuan $pengajuan, User $kaprodi, bool $setujui, ?string $catatan = null, ?PenerbitanService $penerbitan = null): PendaftaranYudisium
    {
        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages(['yudisium' => 'Data pendaftaran yudisium tidak ditemukan.']);
        }
        if ($pendaftaran->tahap !== TahapYudisium::MenungguKaprodi || $pendaftaran->status_pa !== 'Disetujui') {
            throw ValidationException::withMessages(['tahap' => 'Pengajuan belum disetujui Dosen PA sehingga belum dapat diputus Kaprodi.']);
        }
        $kaprodiId = $pendaftaran->kaprodi_id ?? $this->cariKaprodi($pengajuan)?->id;
        if (! $kaprodiId || ((int) $kaprodiId !== $kaprodi->id && ! $kaprodi->punyaPeran([PeranKode::SuperAdmin]))) {
            throw new AuthorizationException('Hanya Kaprodi Prodi mahasiswa yang bersangkutan yang dapat memutus persetujuan Kaprodi.');
        }

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $kaprodi, $setujui, $catatan, $penerbitan) {
            $pendaftaran->update([
                'kaprodi_id' => $kaprodi->id,
                'status_kaprodi' => $setujui ? 'Disetujui' : 'Ditolak',
                'ttd_kaprodi_nama' => $setujui ? $kaprodi->name : $pendaftaran->ttd_kaprodi_nama,
                'ttd_kaprodi_jabatan' => $setujui ? 'Ketua Program Studi' : $pendaftaran->ttd_kaprodi_jabatan,
                'ttd_kaprodi_nidn' => $setujui ? ($kaprodi->profilDosen?->nidn ?? $kaprodi->profilDosen?->nbm) : $pendaftaran->ttd_kaprodi_nidn,
                'ttd_kaprodi_waktu' => $setujui ? now() : $pendaftaran->ttd_kaprodi_waktu,
                'catatan_kaprodi' => $catatan,
            ]);

            if ($setujui) {
                $pendaftaran->update(['tahap' => TahapYudisium::SiapDiajukan->value]);
                $this->catatLinimasa($pengajuan, $kaprodi, 'Keputusan Kaprodi: Disetujui → siap diajukan ke Fakultas', $catatan ?? 'Surat Persetujuan Yudisium telah ditandatangani Kaprodi.');
                AuditLog::catat('keputusan_kaprodi_yudisium', 'pengajuan', (string) $pengajuan->id, ['keputusan' => 'Disetujui'], $kaprodi);

                if ($penerbitan) {
                    $penerbitan->terbitkanSuratPersetujuanYudisium($pengajuan, $kaprodi);
                }
            } else {
                $pendaftaran->update(['tahap' => TahapYudisium::RevisiMahasiswa->value]);
                $this->catatLinimasa($pengajuan, $kaprodi, 'Keputusan Kaprodi: Ditolak (perlu revisi)', $catatan);
                AuditLog::catat('keputusan_kaprodi_yudisium', 'pengajuan', (string) $pengajuan->id, ['keputusan' => 'Ditolak', 'catatan' => $catatan], $kaprodi);
            }

            return $pendaftaran->fresh();
        });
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
     * Verifikasi Form 06 oleh Dosen PA (portal privat).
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
                'status' => "Pengajuan yudisium dengan status '{$pengajuan->status->value}' tidak dapat diverifikasi pada Form 06.",
            ]);
        }

        // Pastikan hanya Dosen PA bersangkutan yang berhak memverifikasi Form 06
        if ($dosenPa->id !== (int) $pendaftaran->dosen_pa_id && ! $dosenPa->punyaPeran([PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Dosen PA pembimbing akademik yang berwenang mengisi Form 06 yudisium.');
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
                        'checklist' => 'Seluruh 5 butir persyaratan Form 06 wajib dipenuhi untuk menyetujui rekomendasi yudisium.',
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
                'aksi' => 'Verifikasi Form 06 Dosen PA: '.$statusStr,
                'catatan' => $catatan ?? "Form 06 telah diverifikasi oleh {$dosenPa->name}.",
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
                'dosen_pa' => 'Kelulusan yudisium belum dapat diproses sebelum disetujui Dosen PA pada Form 06.',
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
            $snapshot = $pengajuan->snapshot_data ?? [];
            $snapshot['data_form']['ipk'] = $ipk;
            $snapshot['data_form']['total_sks'] = $totalSks;
            $snapshot['data_form']['tanggal_lulus'] = $tanggalLulus;
            $pengajuan->snapshot_data = $snapshot;
            $pengajuan->status = StatusPengajuan::Disetujui;
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->getOriginal('status')?->value ?? $pengajuan->status->value,
                'status_ke' => StatusPengajuan::Disetujui->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => 'admin_fakultas',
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
}
