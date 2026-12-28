@php
    $isDosen = $isDosen ?? false;
    $rutePrefix = $rutePrefix ?? ($isDosen ? 'dasbor.dosen' : 'dasbor.mahasiswa');
    $ruteDaftar = $ruteDaftar ?? ($isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya');
@endphp
<x-layouts.app>
    <x-slot:title>Ajukan {{ $layanan->nama }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => $isDosen ? 'Pengajuan Saya' : 'Layanan Saya', 'url' => route($ruteDaftar)],
            ['label' => 'Pengajuan ' . $layanan->nama]
        ]
    </x-slot:breadcrumbs>

    @php
        $profil = $isDosen
            ? ($user->profilDosen ?? $user->profilMahasiswa)
            : ($user->profilMahasiswa ?? $user->profilDosen);
        $kunciAtasNamaProdi = $kunciAtasNamaProdi ?? false;
        $infoJabatanProdi = $infoJabatanProdi ?? null;
        $draftData = $pengajuan?->snapshot_data['data_form'] ?? [];
        $butuhAlurTtdLuar = $layanan->butuhTtdLuarPascaDekan();
        $konfigTtdLuar = $konfigTtdLuar ?? ($butuhAlurTtdLuar ? app(\App\Services\PersetujuanTtdLuarService::class)->konfigurasiAlur($layanan) : null);
        $riwayatCutiOtomatis = $riwayatCutiOtomatis ?? null;
        $persyaratanPemohon = $layanan->persyaratan
            ->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin)
            ->filter(fn ($syarat) => $syarat->is_active !== false && $syarat->adalahTahapAwal())
            ->sortBy('urutan')
            ->values();
        $persyaratanPascaPersetujuan = $layanan->persyaratan
            ->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin)
            ->filter(fn ($syarat) => $syarat->is_active !== false && $syarat->adalahPascaPersetujuan())
            ->sortBy('urutan')
            ->values();
        $hasPersyaratan = $persyaratanPemohon->count() > 0;
        $dosenPaRelasiAktif = app(\App\Services\RelasiAkademikService::class)->dosenPaAktifMahasiswa($user);
        $dosenPaRelasiId = $dosenPaRelasiAktif?->id;
        $dosenPaRelasiNama = $dosenPaRelasiAktif
            ? \App\Support\DaftarDosenPilihan::namaUntukArsip($dosenPaRelasiAktif)
            : null;
        $isLayananTurnitin = ($layanan->kode ?? null) === '13' || ($layanan->slug ?? null) === 'cek-turnitin';
        $nilaiPemeriksaanTurnitinKe = (int) ($pemeriksaanTurnitinKe ?? 1);

        $adalahYudisiumAwal = ($layanan->kode ?? null) === '15_16';
        $isModeRevisiAwal = in_array($pengajuan?->status, [\App\Enums\StatusPengajuan::PerluRevisi, \App\Enums\StatusPengajuan::Ditolak], true);
        $pendaftaranYudisiumAwal = $adalahYudisiumAwal ? $pengajuan?->yudisium : null;
        $tahapYudisiumAwal = $adalahYudisiumAwal
            ? ($pendaftaranYudisiumAwal?->tahap instanceof \App\Enums\TahapYudisium
                ? $pendaftaranYudisiumAwal->tahap->value
                : (\App\Enums\TahapYudisium::tryFrom((string) ($pendaftaranYudisiumAwal?->tahap ?? 'Persiapan'))?->value ?? 'Persiapan'))
            : null;
        $yudisiumBerkasSaja = $adalahYudisiumAwal && ($isModeRevisiAwal || $tahapYudisiumAwal === 'SiapDiajukan');

        if ($yudisiumBerkasSaja) {
            $langkahItems = [
                ['nomor' => 1, 'judul' => 'Unggah Daftar Persyaratan', 'deskripsi' => 'Berkas untuk Admin FRS'],
                ['nomor' => 2, 'judul' => 'Konfirmasi & Ajukan', 'deskripsi' => 'Ajukan ke Fakultas'],
            ];
        } elseif ($butuhAlurTtdLuar) {
            $langkahItems = [
                ['nomor' => 1, 'judul' => 'Isian Formulir', 'deskripsi' => 'Biodata & Tujuan'],
                ['nomor' => 2, 'judul' => 'Unggah Berkas', 'deskripsi' => 'Syarat Awal'],
                ['nomor' => 3, 'judul' => 'Kirim Persetujuan', 'deskripsi' => $konfigTtdLuar['deskripsi_langkah_3'] ?? 'TTD & Scan Paraf'],
                ['nomor' => 4, 'judul' => 'Konfirmasi', 'deskripsi' => 'Verifikasi Akhir'],
            ];
        } else {
            $langkahItems = [
                ['nomor' => 1, 'judul' => 'Isian Formulir', 'deskripsi' => $adalahYudisiumAwal ? 'Data yudisium' : 'Biodata & Keperluan'],
            ];
            if ($hasPersyaratan) {
                $langkahItems[] = [
                    'nomor' => 2,
                    'judul' => $adalahYudisiumAwal ? 'Unggah Daftar Persyaratan' : 'Unggah Berkas',
                    'deskripsi' => $adalahYudisiumAwal ? 'Berkas untuk Admin FRS' : 'Persyaratan Dokumen',
                ];
                $langkahItems[] = [
                    'nomor' => 3,
                    'judul' => $adalahYudisiumAwal ? 'Konfirmasi & Ajukan' : 'Konfirmasi',
                    'deskripsi' => $adalahYudisiumAwal ? 'Ajukan ke Fakultas' : 'Periksa & Ajukan',
                ];
            } else {
                $langkahItems[] = ['nomor' => 2, 'judul' => 'Konfirmasi', 'deskripsi' => 'Periksa & Ajukan'];
            }
        }

        $nilaiOtomatis = fn ($kolom) => match ($kolom->nama_kolom) {
            'nama' => ($isDosen && $user->profilDosen)
                ? ($user->name . ($user->profilDosen->gelar ? ', ' . $user->profilDosen->gelar : ''))
                : ($user->profilDosen && ! $user->profilMahasiswa
                    ? ($user->name . ($user->profilDosen->gelar ? ', ' . $user->profilDosen->gelar : ''))
                    : $user->name),
            'nim' => $isDosen
                ? ($user->profilDosen?->nidn ?? '')
                : ($user->profilMahasiswa?->nim ?? $user->profilDosen?->nidn ?? ''),
            'nidn' => $user->profilDosen?->nidn ?? '',
            'prodi' => $profil?->prodi?->nama ?? '',
            'semester' => (string) ($user->profilMahasiswa?->semester_berjalan ?? 1),
            'tahun_akademik' => app(\App\Services\NormalisasiService::class)->formatTahunAkademik(),
            'tempat_lahir' => $user->profilMahasiswa?->tempat_lahir ?? '',
            'tanggal_lahir' => $user->profilMahasiswa?->tanggal_lahir?->format('d/m/Y') ?? '',
            'no_hp', 'kontak', 'no_wa' => $isDosen
                ? ($user->profilDosen?->no_wa ?? '')
                : ($user->profilMahasiswa?->no_hp ?? $user->profilMahasiswa?->no_wa ?? $user->profilDosen?->no_wa ?? ''),
            default => old($kolom->nama_kolom, $draftData[$kolom->nama_kolom] ?? ''),
        };

        $nilaiScalar = fn ($nilai) => is_scalar($nilai) ? (string) $nilai : '';

        $aturanKlien = [];
        $nilaiAwal = [];
        foreach ($layanan->kolom as $kolomItem) {
            if ($isLayananTurnitin && in_array($kolomItem->nama_kolom, ['pengajuan_ke', 'pengajuan_sebelumnya_id'], true)) {
                if ($kolomItem->nama_kolom === 'pengajuan_ke') {
                    $nilaiAwal['pengajuan_ke'] = (string) $nilaiPemeriksaanTurnitinKe;
                }

                continue;
            }

            // Yudisium fase fakultas: data sudah dari menu Pendaftaran Yudisium — jangan validasi ulang di klien.
            if ($yudisiumBerkasSaja) {
                if ($kolomItem->tipe_kolom->value === 'otomatis_dari_akun') {
                    $nilaiAwal[$kolomItem->nama_kolom] = $nilaiScalar($nilaiOtomatis($kolomItem));
                } else {
                    $nilaiAwal[$kolomItem->nama_kolom] = $nilaiScalar(old($kolomItem->nama_kolom, $draftData[$kolomItem->nama_kolom] ?? ''));
                }

                continue;
            }

            $aturanKlien[$kolomItem->nama_kolom] = $kolomItem->konfigurasiKlien();

            if ($kolomItem->tipe_kolom->value === 'rentang_tanggal') {
                foreach (['_mulai', '_selesai'] as $akhiran) {
                    $nilaiAwal[$kolomItem->nama_kolom . $akhiran] = $nilaiScalar(old($kolomItem->nama_kolom . $akhiran, $draftData[$kolomItem->nama_kolom . $akhiran] ?? ''));
                }
            } elseif ($kolomItem->tipe_kolom->value === 'anggota_kelompok') {
                continue;
            } elseif ($kolomItem->tipe_kolom->value === 'otomatis_dari_akun') {
                $nilaiAwal[$kolomItem->nama_kolom] = $nilaiScalar($nilaiOtomatis($kolomItem));
            } else {
                $nilaiAwal[$kolomItem->nama_kolom] = $nilaiScalar(old($kolomItem->nama_kolom, $draftData[$kolomItem->nama_kolom] ?? ''));
            }

            if (($layanan->kode ?? null) === '15_16' && $kolomItem->nama_kolom === 'dosen_pa_id' && $dosenPaRelasiId) {
                $nilaiAwal['dosen_pa_id'] = (string) $dosenPaRelasiId;
            }
        }
        if (($nilaiAwal['jenis_pengajuan'] ?? null) === '') {
            $opsiJenisPengajuan = $layanan->kolom->firstWhere('nama_kolom', 'jenis_pengajuan')?->opsiPilihan() ?? [];
            if (in_array('Personal', $opsiJenisPengajuan, true)) {
                $nilaiAwal['jenis_pengajuan'] = 'Personal';
            }
        }
        if (($nilaiAwal['mode_layanan_gedung'] ?? null) === '') {
            $nilaiAwal['mode_layanan_gedung'] = \App\Services\PenerbitanService::MODE_GEDUNG_GABUNGAN;
        }
        if (($nilaiAwal['jenis_tujuan_gedung'] ?? null) === '') {
            $nilaiAwal['jenis_tujuan_gedung'] = \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
        }
        $isLayananCuti = ($layanan->kode ?? null) === '10';
        $isLayananAktifKembali = ($layanan->kode ?? null) === '11';
        $isLayananRemedial = ($layanan->kode ?? null) === '17_18' || ($layanan->slug ?? null) === 'remedial';
        $kolomTahunAkademik = match ($layanan->kode ?? null) {
            '10' => 'tahun_akademik_mulai',
            '11' => 'tahun_akademik_aktif',
            '12' => 'tahun_akademik_pindah',
            default => null,
        };
        $kuotaCutiHabis = (bool) ($kuotaCuti['habis'] ?? false);
        $buktiCutiOtomatis = $buktiCutiOtomatis ?? null;
        if ($isLayananCuti) {
            $nilaiAwal['durasi_semester'] = '1 Semester';
        }
        if ($isLayananAktifKembali && is_array($buktiCutiOtomatis)) {
            if (($nilaiAwal['kategori_pemohon'] ?? '') === '') {
                $nilaiAwal['kategori_pemohon'] = ($buktiCutiOtomatis['jenis'] ?? '') === \App\Models\CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS
                    ? 'Dicutikan Kampus / Non-Aktif'
                    : 'Cuti Resmi';
            }
            if (($nilaiAwal['nomor_surat_cuti'] ?? '') === '' && filled($buktiCutiOtomatis['nomor_surat'] ?? null)) {
                $nilaiAwal['nomor_surat_cuti'] = (string) $buktiCutiOtomatis['nomor_surat'];
            }
        }
        $tahunAkademikAwal = '';
        if ($kolomTahunAkademik !== null && ($nilaiAwal[$kolomTahunAkademik] ?? '') !== '') {
            if (preg_match('/^(\d{4})(?:\/\d{4})?$/', trim($nilaiAwal[$kolomTahunAkademik]), $cocokTahunAkademik)) {
                $tahunAkademikAwal = $cocokTahunAkademik[1];
                $nilaiAwal[$kolomTahunAkademik] = $tahunAkademikAwal.'/'.((int) $tahunAkademikAwal + 1);
            }
        }
        $isLayananGedung = ($layanan->kode ?? null) === '05_peminjaman_gedung';
        $modeGedungGabungan = \App\Services\PenerbitanService::MODE_GEDUNG_GABUNGAN;
        $modeGedungSaja = \App\Services\PenerbitanService::MODE_GEDUNG_SAJA;
        $modeGedungIzinSaja = \App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA;
        $jenisTujuanGedungLainnya = \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA;

        // Pastikan aturan klien selalu punya kondisi mode, agar tampilan dinamis ikut tab.
        if ($isLayananGedung) {
            foreach (['nama_gedung', 'ruangan_digunakan', 'jenis_tujuan_gedung'] as $namaKolomModeGedung) {
                if (! isset($aturanKlien[$namaKolomModeGedung])) {
                    continue;
                }
                $aturanKlien[$namaKolomModeGedung]['kondisi'] = [
                    'kolom' => 'mode_layanan_gedung',
                    'nilai' => $modeGedungIzinSaja,
                    'operator' => '!=',
                ];
            }
            if (isset($aturanKlien['tempat_kegiatan'])) {
                $aturanKlien['tempat_kegiatan']['kondisi'] = [
                    'kolom' => 'mode_layanan_gedung',
                    'nilai' => $modeGedungIzinSaja,
                    'operator' => '=',
                ];
            }
            if (isset($aturanKlien['instansi_tujuan_alamat'])) {
                $aturanKlien['instansi_tujuan_alamat']['kondisi'] = [
                    'kolom' => 'jenis_tujuan_gedung',
                    'nilai' => $jenisTujuanGedungLainnya,
                    'operator' => '=',
                ];
            }
        }

        $ktmProfilOtomatis = $ktmProfilOtomatis ?? null;
        $pengaturanRemedial = $pengaturanRemedial ?? null;
        $tarifRemedialPerSks = (int) ($pengaturanRemedial['tarif_per_sks'] ?? app(\App\Services\PengaturanService::class)->biayaRemedialPerSks());
        $rekeningRemedial = $pengaturanRemedial['rekening'] ?? app(\App\Services\PengaturanService::class)->rekeningRemedial();

        $berkasTerisi = [];
        foreach ($persyaratanPemohon as $syaratItem) {
            if ($adalahYudisiumAwal && in_array($syaratItem->kode_slot, ['bukti_upload_repositori', \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA], true)) {
                continue;
            }
            $kunciBerkas = 'berkas_' . $syaratItem->kode_slot;
            $aturanKlien[$kunciBerkas] = $syaratItem->konfigurasiKlien();
            if ($isLayananRemedial && $syaratItem->kode_slot === \App\Services\RemedialService::SLOT_FORMULIR) {
                $aturanKlien[$kunciBerkas]['wajib'] = false;
                $berkasTerisi[$kunciBerkas] = true;
            } elseif ($isLayananRemedial && $syaratItem->kode_slot === \App\Services\RemedialService::SLOT_KTM && $ktmProfilOtomatis !== null) {
                $berkasTerisi[$kunciBerkas] = true;
            } else {
                $berkasTerisi[$kunciBerkas] = (bool) $pengajuan?->berkasAktif?->firstWhere('persyaratan_id', $syaratItem->id);
            }
        }

        $anggotaAwal = old('anggota_kelompok', $draftData['anggota_kelompok'] ?? [
            ['nama' => $user->name, 'nim' => $profil?->nim ?? '', 'kontak' => $profil?->no_hp ?? '', 'is_ketua' => true],
            ['nama' => '', 'nim' => '', 'kontak' => '', 'is_ketua' => false],
        ]);

        $rincianMkAwal = old('rincian_mk', null);
        if ($rincianMkAwal === null) {
            $mkDraft = $draftData['rincian_mk'] ?? $draftData['mata_kuliah'] ?? null;
            if (is_array($mkDraft)) {
                $rincianMkAwal = $mkDraft;
            } elseif (is_string($mkDraft) && $mkDraft !== '') {
                $decodedMk = json_decode($mkDraft, true);
                $rincianMkAwal = is_array($decodedMk)
                    ? $decodedMk
                    : [['nama' => $mkDraft, 'kode' => '', 'sks' => '']];
            } else {
                $rincianMkAwal = [['nama' => '', 'kode' => '', 'sks' => '']];
            }
        }

        if (! is_array($rincianMkAwal) || $rincianMkAwal === []) {
            $rincianMkAwal = [['nama' => '', 'kode' => '', 'sks' => '']];
        } else {
            $rincianMkAwal = collect($rincianMkAwal)
                ->filter(fn ($item) => is_array($item))
                ->map(function (array $item): array {
                    $hasil = [
                        'nama' => is_scalar($item['nama'] ?? $item['nama_mk'] ?? null) ? (string) ($item['nama'] ?? $item['nama_mk']) : '',
                        'kode' => is_scalar($item['kode'] ?? $item['kode_mk'] ?? null) ? (string) ($item['kode'] ?? $item['kode_mk']) : '',
                        'sks' => is_scalar($item['sks'] ?? null) ? (string) $item['sks'] : '',
                    ];
                    if (isset($item['nilai_lama']) && is_scalar($item['nilai_lama']) && trim((string) $item['nilai_lama']) !== '') {
                        $hasil['nilai_lama'] = strtoupper(trim((string) $item['nilai_lama']));
                    }

                    return $hasil;
                })
                ->values()
                ->all();

            if ($rincianMkAwal === []) {
                $rincianMkAwal = [['nama' => '', 'kode' => '', 'sks' => '']];
            }
        }

        if ($isLayananRemedial) {
            $totalSksRemedialAwal = collect($rincianMkAwal)->sum(function (array $item): int {
                $sksTeks = trim((string) ($item['sks'] ?? ''));
                if (! preg_match('/^\d+$/', $sksTeks)) {
                    return 0;
                }
                $sksInt = (int) $sksTeks;

                return ($sksInt >= 1 && $sksInt <= 3) ? $sksInt : 0;
            });
            $nilaiAwal['total_sks'] = (string) $totalSksRemedialAwal;
            $nilaiAwal['mata_kuliah'] = json_encode($rincianMkAwal, JSON_UNESCAPED_UNICODE);
        }

        $galatServer = collect($errors->messages())->map(fn ($pesan) => $pesan[0] ?? '')->all();
        $galatUmum = collect($galatServer)->except(array_keys($aturanKlien))->values();
        $adaGalatBerkas = collect($galatServer)->keys()->contains(fn ($kunci) => str_starts_with($kunci, 'berkas_'));
        $adaGalatKolom = collect($galatServer)->keys()->contains(fn ($kunci) => array_key_exists($kunci, $aturanKlien) && ! str_starts_with($kunci, 'berkas_'));

        $konfigurasiFormulir = [
            'langkahAwal' => $yudisiumBerkasSaja
                ? 1
                : (($adaGalatBerkas && ! $adaGalatKolom && $hasPersyaratan) ? 2 : 1),
            'totalLangkah' => $butuhAlurTtdLuar ? 3 : count($langkahItems),
            'hasPersyaratan' => $yudisiumBerkasSaja ? true : $hasPersyaratan,
            'yudisiumBerkasSaja' => $yudisiumBerkasSaja,
            'aturan' => $aturanKlien,
            'nilai' => $nilaiAwal,
            'berkasTerisi' => $berkasTerisi,
            'galatServer' => $galatServer,
            'anggotaList' => array_values($anggotaAwal),
            'rincianMkList' => array_values($rincianMkAwal),
            'batasAnggota' => $layanan->batasAnggota(),
            'isLayananCuti' => $isLayananCuti,
            'isLayananRemedial' => $isLayananRemedial,
            'tarifRemedialPerSks' => $tarifRemedialPerSks,
            'tahunAkademikAwal' => $tahunAkademikAwal,
            'pengajuanId' => $pengajuan?->id,
        ];

        $urlDraf = $pengajuan
            ? route($rutePrefix . '.ajukan.draf', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id])
            : route($rutePrefix . '.ajukan.draf', ['layanan' => $layanan->slug]);

        $isModeRevisi = $isModeRevisiAwal;
        $statusPersyaratanMap = $pengajuan?->statusPersyaratan?->keyBy('persyaratan_id') ?? collect();
        $adalahYudisium = $adalahYudisiumAwal;
        $pendaftaranYudisium = $pendaftaranYudisiumAwal;
        $tahapYudisiumEnum = $adalahYudisium
            ? ($pendaftaranYudisium?->tahap instanceof \App\Enums\TahapYudisium
                ? $pendaftaranYudisium->tahap
                : (\App\Enums\TahapYudisium::tryFrom((string) ($pendaftaranYudisium?->tahap ?? 'Persiapan')) ?? \App\Enums\TahapYudisium::Persiapan))
            : null;
        $tahapYudisium = $tahapYudisiumEnum?->value;
        $yudisiumSiapFakultas = $yudisiumBerkasSaja;
        $daftarTurnitin = $adalahYudisium ? app(\App\Services\YudisiumService::class)->daftarTurnitinPilihan(auth()->user(), (string) ($pendaftaranYudisium?->judul_skripsi_id ?? '')) : [];
        $dosenPaNama = $pendaftaranYudisium?->dosenPa?->name ?? null;
        $pembimbingNama = $pendaftaranYudisium?->pembimbing_nama ?? null;
    @endphp

    <div
        x-data="formPengajuan({{ Js::from($konfigurasiFormulir) }})"
        @berkas-berubah="berkasBerubah($event.detail)"
        @buka-template-dinamis="bukaTemplateDinamis($event.detail)"
        @pengajuan-tersimpan.window="perbaruiPengajuan($event.detail)"
        @dosen-opsi-digambar.window="jadwalkanSinkronEksklusifDosen()"
        class="max-w-4xl mx-auto space-y-6"
    >
        <!-- Header Formulir -->
        <div class="border-b border-[#C9C5BE] pb-5 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight">
                    Formulir {{ $layanan->nama }}
                </h1>
            </div>
            @if(app(\App\Services\ContohDokumenRegistry::class)->punya($layanan))
                @php
                    $urlContohUtama = route('layanan.pratinjau-template', $layanan->slug);
                    $urlContohPermohonanGedung = route('layanan.pratinjau-template', [
                        'layanan' => $layanan->slug,
                        'varian' => 'permohonan',
                    ]);
                    $urlContohPik = route('layanan.pratinjau-template', [
                        'layanan' => $layanan->slug,
                        'varian' => 'izin-kegiatan',
                    ]);
                    $urlContohDosen = route('layanan.pratinjau-template', [
                        'layanan' => $layanan->slug,
                        'varian' => 'dosen',
                    ]);
                    $urlContohProdi = route('layanan.pratinjau-template', [
                        'layanan' => $layanan->slug,
                        'varian' => 'prodi',
                    ]);
                @endphp
                <div class="shrink-0">
                    <a
                        @if(($layanan->kode ?? null) === '05_peminjaman_gedung')
                            :href="nilai.mode_layanan_gedung === @js(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA) ? @js($urlContohPik) : (nilai.mode_layanan_gedung === @js(\App\Services\PenerbitanService::MODE_GEDUNG_SAJA) ? @js($urlContohPermohonanGedung) : @js($urlContohUtama))"
                        @elseif($isDosen && ($layanan->kode ?? null) === '05_rekomendasi_prodi')
                            :href="nilai.atas_nama === 'Program Studi' ? @js($urlContohProdi) : @js($urlContohDosen)"
                        @elseif($isDosen && ($layanan->kode ?? null) === '05_kunjungan_industri')
                            href="{{ $urlContohProdi }}"
                        @else
                            href="{{ $urlContohUtama }}"
                        @endif
                        target="_blank"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#F0EDE8] hover:border-[#BB080B] transition-all shadow-2xs"
                        title="Buka contoh format surat resmi yang akan diterbitkan"
                    >
                        <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Pratinjau Format Dokumen</span>
                    </a>
                </div>
            @endif
        </div>

        @if($adalahYudisium)
            <div class="p-4 sm:p-5 rounded-2xl bg-[#FEF7E8] border-2 border-[#F7DCB0] text-xs text-[#945B00] space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold text-[#191919]">Yudisium</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#945B00]/10 text-[#945B00] border border-[#F7DCB0]">
                        {{ $tahapYudisiumEnum?->label() ?? 'Persiapan' }}
                    </span>
                </div>
                <p class="text-neutral-700 leading-relaxed">
                    @if(! $yudisiumSiapFakultas)
                        Halaman ini digunakan untuk <strong>unggah Daftar Persyaratan</strong> dan <strong>Ajukan ke Fakultas</strong> setelah Dosen PA dan Kaprodi menyetujui Surat Persetujuan Yudisium.
                        Selesaikan terlebih dahulu alur di menu
                        <a href="{{ route('dasbor.mahasiswa.yudisium') }}" class="font-semibold underline hover:text-[#7A4500]">Pendaftaran Yudisium</a>.
                        @if(! $dosenPaRelasiNama && ! $dosenPaNama)
                            Anda belum memiliki relasi Dosen PA yang dikonfirmasi. Silakan
                            <a href="{{ route('dasbor.mahasiswa.ajukan-relasi') }}" class="font-semibold underline hover:text-[#7A4500]">ajukan relasi terlebih dahulu</a>.
                        @endif
                    @else
                        Dosen PA dan Ketua Program Studi telah menyetujui Surat Persetujuan Yudisium. Data formulir sudah terkunci dari menu Pendaftaran Yudisium dan Surat Persetujuan Yudisium otomatis masuk ke berkas persyaratan. Lengkapi sisa berkas lalu ajukan ke fakultas.
                    @endif
                </p>
                @if($yudisiumSiapFakultas && $pengajuan)
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a
                            href="{{ route('dasbor.mahasiswa.yudisium.unduh-surat', $pengajuan) }}"
                            class="min-h-[40px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#945B00] text-white text-xs font-semibold hover:bg-[#7A4500] transition-colors shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Unduh Surat Persetujuan</span>
                        </a>
                        <a
                            href="{{ route('dasbor.mahasiswa.yudisium') }}"
                            class="min-h-[40px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-[#C9C5BE] text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]"
                        >
                            <svg class="w-4 h-4 shrink-0 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span>Lihat Status di Menu Pendaftaran</span>
                        </a>
                    </div>
                @endif
                @if($yudisiumSiapFakultas && $pendaftaranYudisium)
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-3 border-t border-[#F7DCB0] text-xs">
                        <div class="sm:col-span-2 lg:col-span-4 p-3 rounded-xl bg-white/80 border border-[#F7DCB0]">
                            <dt class="text-[11px] font-semibold text-[#945B00]">Judul (ID)</dt>
                            <dd class="mt-0.5 font-semibold text-[#191919] leading-relaxed">{{ $pendaftaranYudisium->judul_skripsi_id ?: '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4 p-3 rounded-xl bg-white/80 border border-[#F7DCB0]">
                            <dt class="text-[11px] font-semibold text-[#945B00]">Judul (EN)</dt>
                            <dd class="mt-0.5 font-medium text-[#191919] leading-relaxed">{{ $pendaftaranYudisium->judul_skripsi_en ?: '-' }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-surface border border-status-warning-border">
                            <dt class="text-xs font-semibold text-status-warning">Nilai TA</dt>
                            <dd class="mt-0.5 font-semibold text-carbon tabular-nums">{{ \App\Models\PendaftaranYudisium::labelNilaiTa($pendaftaranYudisium->nilai_ta) }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-surface border border-status-warning-border">
                            <dt class="text-xs font-semibold text-status-warning">IPK &amp; SKS Riil (Transkrip)</dt>
                            <dd class="mt-0.5 font-semibold text-carbon tabular-nums">
                                IPK {{ $pendaftaranYudisium->ipk_riil !== null ? number_format((float) $pendaftaranYudisium->ipk_riil, 2, '.', '') : '-' }}
                                &bull; {{ $pendaftaranYudisium->sks_riil !== null ? $pendaftaranYudisium->sks_riil.' SKS' : '-' }}
                            </dd>
                        </div>
                        <div class="p-3 rounded-xl bg-white/80 border border-[#F7DCB0]">
                            <dt class="text-[11px] font-semibold text-[#945B00]">Ukuran Toga</dt>
                            <dd class="mt-0.5 font-semibold text-[#191919]">{{ $pendaftaranYudisium->ukuran_toga ?: '-' }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-white/80 border border-[#F7DCB0]">
                            <dt class="text-[11px] font-semibold text-[#945B00]">Pembimbing</dt>
                            <dd class="mt-0.5 font-semibold text-[#191919]">{{ $pendaftaranYudisium->pembimbing_nama ?: '-' }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-white/80 border border-[#F7DCB0]">
                            <dt class="text-[11px] font-semibold text-[#945B00]">Penguji</dt>
                            <dd class="mt-0.5 font-semibold text-[#191919]">{{ trim(($pendaftaranYudisium->penguji_1_nama ?? '').' / '.($pendaftaranYudisium->penguji_2_nama ?? ''), ' /') ?: '-' }}</dd>
                        </div>
                    </dl>
                @endif
            </div>
        @endif

        @if($isModeRevisi)
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border-2 border-[#F7DCB0] text-xs text-[#945B00] space-y-1">
                <div class="font-bold">Mode Perbaikan Pengajuan &bull; Tiket <span class="font-mono text-[#191919]">{{ $pengajuan->nomor_tiket }}</span></div>
                <p class="text-neutral-700 leading-relaxed">
                    Anda sedang memperbaiki permohonan yang ditolak/dikembalikan Admin Fakultas pada tiket yang sama (nomor tiket tidak berubah). Setelah dikirim ulang, pengajuan akan otomatis masuk kembali ke daftar verifikasi.
                </p>
            </div>
        @endif

        <!-- Stepper Penanda Tahapan M1 -->
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] shadow-xs">
            <x-stepper :langkah="$langkahItems" alpineLangkah="langkahAktif" />
        </div>

        @if(!empty($riwayatPenolakanRevisi ?? []))
            <div class="p-5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-bold text-[#945B00] flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Catatan Revisi / Penolakan Sebelumnya</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#945B00]/10 text-[#945B00]">
                        {{ count($riwayatPenolakanRevisi) }} Catatan
                    </span>
                </div>
                <p class="text-[11px] text-neutral-700 leading-relaxed">
                    Gunakan catatan evaluasi berikut sebagai acuan perbaikan sebelum mengirim pengajuan ulang:
                </p>
                <div class="space-y-2">
                    @foreach($riwayatPenolakanRevisi as $catatanItem)
                        <div class="p-3 rounded-xl bg-white border {{ $catatanItem['tipe'] === 'ditolak' ? 'border-[#F8B4B4]' : 'border-[#F7DCB0]' }} space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <span class="font-bold {{ $catatanItem['tipe'] === 'ditolak' ? 'text-[#BB080B]' : 'text-[#945B00]' }}">
                                    {{ $catatanItem['label'] }}
                                    @if($catatanItem['nomor_tiket'])
                                        &middot; <span class="font-mono">{{ $catatanItem['nomor_tiket'] }}</span>
                                    @endif
                                </span>
                                <span class="font-mono tabular-nums text-neutral-500">
                                    {{ $catatanItem['waktu'] }}
                                </span>
                            </div>
                            <p class="text-[#191919] font-medium leading-relaxed">{{ $catatanItem['alasan'] }}</p>
                            <p class="text-[10px] text-neutral-500">Oleh: {{ $catatanItem['aktor'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Galat yang tidak terkait satu isian tertentu (akses akun, jadwal layanan, aturan khusus layanan) --}}
        @if ($galatUmum->isNotEmpty())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1" role="alert">
                <div class="font-bold">Permohonan belum dapat diajukan:</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($galatUmum as $pesanUmum)
                        <li>{{ $pesanUmum }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($kuotaCuti) && $kuotaCuti['batas_maksimal'] !== null)
            <div class="p-4 rounded-2xl border text-xs space-y-1 {{ $kuotaCutiHabis ? 'bg-red-50 border-red-200 text-[#BB080B]' : 'bg-[#F0EDE8]/60 border-[#C9C5BE] text-[#191919]' }}" role="status">
                <div class="font-bold">
                    Kuota Cuti Akademik: terpakai {{ $kuotaCuti['total_terpakai'] }} dari {{ $kuotaCuti['batas_maksimal'] }} semester
                </div>
                @if($kuotaCutiHabis)
                    <p class="text-[#BB080B] leading-relaxed">
                        Batas maksimal akumulasi cuti akademik ({{ $kuotaCuti['batas_maksimal'] }} semester) telah tercapai ({{ $kuotaCuti['terpakai_disetujui'] }} disetujui/terbit, {{ $kuotaCuti['terpakai_proses'] }} sedang diproses). Anda tidak dapat mengajukan permohonan cuti baru.
                    </p>
                @endif
            </div>
        @endif

        <!-- Formulir Multi-Langkah -->
        <form 
            id="form-pengajuan"
            method="POST" 
            novalidate
            action="{{ $pengajuan ? route($rutePrefix . '.ajukan.kirim', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) : route($rutePrefix . '.ajukan.kirim', ['layanan' => $layanan->slug]) }}"
            class="space-y-6"
            @click="catatTombolSubmit($event)"
            @submit="validasiSubmit($event)"
        >
            @csrf

            <!-- ================= LANGKAH 1: ISIAN FORMULIR & BIODATA ================= -->
            @unless($yudisiumBerkasSaja)
            <div x-show="langkahAktif === 1" class="space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-6">
                    <div class="border-b border-[#C9C5BE]/60 pb-3">
                        <h2 class="text-base font-bold text-[#191919]">Data Permohonan & Biodata Akademik</h2>
                        <p class="text-xs text-neutral-500">
                            Kolom dengan tanda bintang (<span class="text-[#BB080B] font-bold">*</span>) wajib diisi. Data biodata bertanda otomatis terisi langsung dari profil akun Anda.
                        </p>
                    </div>

                    @php
                        $petaKolom = $layanan->kolom->keyBy('nama_kolom');
                        $pasanganTanggalJam = [];
                        if ($petaKolom->has('tanggal_mulai') && $petaKolom->has('waktu_mulai')) {
                            $pasanganTanggalJam['tanggal_mulai'] = $petaKolom->get('waktu_mulai');
                        }
                        if ($petaKolom->has('tanggal_selesai') && $petaKolom->has('waktu_selesai')) {
                            $pasanganTanggalJam['tanggal_selesai'] = $petaKolom->get('waktu_selesai');
                        }
                        $kolomJamDigabung = collect($pasanganTanggalJam)->pluck('nama_kolom')->all();
                        $modeGabungan = $modeGedungGabungan;
                        $modeIzinSaja = $modeGedungIzinSaja;
                    @endphp

                    @if($kunciAtasNamaProdi)
                        <input type="hidden" name="atas_nama" value="Program Studi">
                        <div class="p-3.5 rounded-xl bg-[#F0EDE8]/70 border border-[#C9C5BE] text-xs text-[#191919] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="space-y-0.5">
                                <p class="font-bold text-[#191919]">Diajukan Atas Nama Program Studi {{ $infoJabatanProdi['prodi'] ?? ($profil?->prodi?->nama ?? '') }}</p>
                                <p class="text-[11px] text-neutral-600">
                                    Khusus akun Dosen, permohonan ini diwakilkan oleh {{ $infoJabatanProdi['jabatan'] ?? 'Pimpinan Program Studi' }} atas nama Program Studi.
                                </p>
                            </div>
                            <span class="inline-flex items-center self-start sm:self-center px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-[#191919] text-white shrink-0">
                                Program Studi
                            </span>
                        </div>
                    @endif

                    @if($isLayananGedung)
                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-neutral-700">Jenis Permohonan <span class="text-[#BB080B] font-bold">*</span></p>
                            <input type="hidden" name="mode_layanan_gedung" x-model="nilai.mode_layanan_gedung">
                            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis permohonan gedung">
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="nilai.mode_layanan_gedung === @js($modeGabungan)"
                                    @click="nilai.mode_layanan_gedung = @js($modeGabungan); if (nilai.tempat_kegiatan) { nilai.tempat_kegiatan = ''; }"
                                    :class="nilai.mode_layanan_gedung === @js($modeGabungan) ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'"
                                    class="min-h-[40px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors"
                                >
                                    {{ $modeGabungan }}
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="nilai.mode_layanan_gedung === @js($modeGedungSaja)"
                                    @click="nilai.mode_layanan_gedung = @js($modeGedungSaja); if (nilai.tempat_kegiatan) { nilai.tempat_kegiatan = ''; }"
                                    :class="nilai.mode_layanan_gedung === @js($modeGedungSaja) ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'"
                                    class="min-h-[40px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors"
                                >
                                    {{ $modeGedungSaja }}
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="nilai.mode_layanan_gedung === @js($modeIzinSaja)"
                                    @click="nilai.mode_layanan_gedung = @js($modeIzinSaja); if (nilai.jenis_tujuan_gedung) { nilai.jenis_tujuan_gedung = ''; } if (nilai.instansi_tujuan_alamat) { nilai.instansi_tujuan_alamat = ''; } if (nilai.nama_gedung) { nilai.nama_gedung = ''; } if (nilai.ruangan_digunakan) { nilai.ruangan_digunakan = ''; }"
                                    :class="nilai.mode_layanan_gedung === @js($modeIzinSaja) ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'"
                                    class="min-h-[40px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors"
                                >
                                    {{ $modeIzinSaja }}
                                </button>
                            </div>
                            <p class="text-[11px] text-neutral-500" x-text="nilai.mode_layanan_gedung === @js($modeIzinSaja) ? 'Menghasilkan Surat Izin Kegiatan (PIK) saja.' : (nilai.mode_layanan_gedung === @js($modeGedungSaja) ? 'Menghasilkan Surat Permohonan Peminjaman Gedung (PP) saja tanpa Surat Izin Kegiatan.' : 'Menghasilkan Surat Permohonan Peminjaman (PP) dan Surat Izin Kegiatan (PIK).')"></p>
                            <template x-if="galat('mode_layanan_gedung')">
                                <p class="text-xs text-[#BB080B]" x-text="galat('mode_layanan_gedung')"></p>
                            </template>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($layanan->kolom as $kolom)
                            @php
                                $namaKolom = $kolom->nama_kolom;
                                $atributKondisi = empty($kolom->kondisi_kolom) ? '' : "x-show=\"kolomAktif('{$namaKolom}')\" x-cloak";

                                // Bind langsung ke tab mode agar perubahan tampilan instan di klien.
                                if ($isLayananGedung) {
                                    if (in_array($namaKolom, ['nama_gedung', 'ruangan_digunakan', 'jenis_tujuan_gedung'], true)) {
                                        $atributKondisi = 'x-show="nilai.mode_layanan_gedung !== '.\Illuminate\Support\Js::from($modeIzinSaja).'" x-cloak';
                                    } elseif ($namaKolom === 'tempat_kegiatan') {
                                        $atributKondisi = 'x-show="nilai.mode_layanan_gedung === '.\Illuminate\Support\Js::from($modeIzinSaja).'" x-cloak';
                                    } elseif ($namaKolom === 'instansi_tujuan_alamat') {
                                        $atributKondisi = 'x-show="nilai.mode_layanan_gedung !== '.\Illuminate\Support\Js::from($modeIzinSaja).' && nilai.jenis_tujuan_gedung === '.\Illuminate\Support\Js::from($jenisTujuanGedungLainnya).'" x-cloak';
                                    }
                                }
                            @endphp

                            @if($isLayananGedung && $namaKolom === 'mode_layanan_gedung')
                                @continue
                            @endif

                            @if($isLayananTurnitin && $namaKolom === 'pengajuan_sebelumnya_id')
                                @continue
                            @endif

                            @if(in_array($namaKolom, $kolomJamDigabung, true))
                                @continue
                            @endif

                            <!-- Kolom Pemeriksaan Ke- Turnitin (Otomatis dari Sistem, Tanpa Input Pengguna) -->
                            @if($isLayananTurnitin && $namaKolom === 'pengajuan_ke')
                                @php
                                    $tiketTurnitinSebelumnya = $pengajuan?->pengajuanSebelumnya?->nomor_tiket;
                                @endphp
                                <div class="space-y-1.5 md:col-span-2">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        <span class="text-[10px] text-neutral-400 font-normal">(Otomatis dari Sistem)</span>
                                    </label>
                                    <div class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 text-[#191919] text-xs font-semibold flex flex-wrap items-center justify-between gap-2 select-none">
                                        <span>Pemeriksaan ke-{{ $nilaiPemeriksaanTurnitinKe }}</span>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($tiketTurnitinSebelumnya)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-white text-neutral-700 border border-[#C9C5BE]">
                                                    Lanjutan {{ $tiketTurnitinSebelumnya }}
                                                </span>
                                            @endif
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-neutral-200 text-neutral-700">
                                                Terkunci Otomatis
                                            </span>
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-neutral-500">
                                        Disesuaikan otomatis oleh sistem berdasarkan riwayat pengajuan cek plagiasi resmi Anda (tidak termasuk draf dan pengajuan dibatalkan).
                                    </p>
                                </div>

                            <!-- Kolom Gabungan Tanggal & Jam 24-Jam -->
                            @elseif(isset($pasanganTanggalJam[$namaKolom]))
                                @php
                                    $kolomJam = $pasanganTanggalJam[$namaKolom];
                                    $namaJam = $kolomJam->nama_kolom;
                                    $labelGabungan = str_starts_with($kolom->label, 'Tanggal ')
                                        ? 'Tanggal & Jam ' . substr($kolom->label, strlen('Tanggal '))
                                        : $kolom->label . ' & Jam';
                                @endphp
                                <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="(galat('{{ $namaKolom }}') || galat('{{ $namaJam }}')) ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $labelGabungan }} (WITA)
                                        @if($kolom->wajib || $kolomJam->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    @php
                                        $nilaiTanggalJam = $nilaiAwal[$namaKolom] ?? '';
                                        $nilaiJam = str_replace('.', ':', $nilaiAwal[$namaJam] ?? '');
                                        $nilaiTanggalJamTampil = '';
                                        if ($nilaiTanggalJam && $nilaiJam) {
                                            try {
                                                $nilaiTanggalJamTampil = \Carbon\Carbon::parse($nilaiTanggalJam)->format('d/m/Y') . ' ' . $nilaiJam;
                                            } catch (\Throwable) {
                                                $nilaiTanggalJamTampil = '';
                                            }
                                        }
                                    @endphp
                                    <input type="hidden" name="{{ $namaKolom }}" :value="nilai['{{ $namaKolom }}']">
                                    <input type="hidden" name="{{ $namaJam }}" :value="nilai['{{ $namaJam }}']">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            data-datetime-field="{{ $namaKolom }}"
                                            value="{{ $nilaiTanggalJamTampil }}"
                                            placeholder="dd/mm/yyyy HH:mm"
                                            autocomplete="off"
                                            x-init="window.initDateTimePicker && window.initDateTimePicker($el); if ('{{ $namaKolom }}' === 'tanggal_selesai') { sinkronMinTanggalSelesai(); }"
                                            @input="aturTanggalJam('{{ $namaKolom }}', '{{ $namaJam }}', $el.value)"
                                            @change="aturTanggalJam('{{ $namaKolom }}', '{{ $namaJam }}', $el.value); sentuhField('{{ $namaKolom }}'); sentuhField('{{ $namaJam }}'); ubahField('{{ $namaKolom }}'); ubahField('{{ $namaJam }}')"
                                            @blur="sentuhField('{{ $namaKolom }}'); sentuhField('{{ $namaJam }}')"
                                            :aria-invalid="(galat('{{ $namaKolom }}') || galat('{{ $namaJam }}')) ? 'true' : 'false'"
                                            :class="(galat('{{ $namaKolom }}') || galat('{{ $namaJam }}')) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                            class="w-full px-3.5 py-2.5 pr-10 rounded-xl border text-xs font-mono text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                        >
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <x-galat-kolom :nama="$namaKolom" />
                                    <x-galat-kolom :nama="$namaJam" />
                                </div>

                            <!-- Kolom Otomatis Dari Akun (Read-only) -->
                            @elseif($kolom->tipe_kolom->value === 'otomatis_dari_akun')
                                <div class="space-y-1.5 {{ in_array($namaKolom, ['nama', 'prodi']) ? 'md:col-span-2' : '' }}" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        <span class="text-[10px] text-neutral-400 font-normal">(Otomatis dari Akun)</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="{{ $namaKolom }}" 
                                        value="{{ $nilaiAwal[$namaKolom] ?? '' }}" 
                                        readonly
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 text-xs font-medium cursor-not-allowed focus:outline-none"
                                    >
                                    <x-galat-kolom :nama="$namaKolom" />
                                    @if(in_array($namaKolom, ['no_hp', 'no_wa', 'kontak'], true) && trim((string) ($nilaiAwal[$namaKolom] ?? '')) === '')
                                        <p class="text-[11px] text-[#BB080B]">
                                            Nomor WhatsApp pada profil Anda belum terisi.
                                            <a href="{{ route('profil') }}" class="font-semibold underline hover:text-[#990609]">Lengkapi di halaman Profil</a>.
                                        </p>
                                    @endif
                                </div>

                            <!-- Kolom Teks Pendek -->
                            @elseif($kolom->tipe_kolom->value === 'teks' || $kolom->tipe_kolom->value === 'teks_pendek')
                                @php
                                    $isKolomIpk = $kolom->apakahKolomIpk();
                                @endphp
                                <div class="space-y-1.5 {{ in_array($namaKolom, ['keperluan', 'tujuan_surat', 'instansi', 'judul', 'judul_tugas', 'nama_instansi']) ? 'md:col-span-2' : '' }}" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    @if($kolomTahunAkademik !== null && $namaKolom === $kolomTahunAkademik)
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="4"
                                                pattern="[0-9]{4}"
                                                autocomplete="off"
                                                x-model="tahunAkademikAwal"
                                                placeholder="Contoh: 2026"
                                                @keydown="blokirNonAngkaBulat($event)"
                                                @input="perbaruiTahunAkademik('{{ $namaKolom }}', $el.value)"
                                                @blur="sentuhField('{{ $namaKolom }}')"
                                                :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                                :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                class="w-full px-3.5 py-2.5 rounded-xl border text-xs font-mono text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] focus:border-[#BB080B] transition-all"
                                            >
                                            <span
                                                class="shrink-0 px-3 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/70 text-xs font-mono font-semibold text-neutral-700"
                                                x-text="/^\d{4}$/.test(tahunAkademikAwal) ? '/ ' + (Number(tahunAkademikAwal) + 1) : '/ ----'"
                                            ></span>
                                        </div>
                                        <input type="hidden" name="{{ $namaKolom }}" :value="nilai['{{ $namaKolom }}']">
                                        <p class="text-[11px] text-neutral-500">Masukkan 4 digit angka tahun mulai (contoh: 2026 untuk 2026/2027).</p>
                                    @elseif(($layanan->slug === 'sk-ormawa' || $layanan->kode === 'sk-ormawa') && $namaKolom === 'nama_ormawa')
                                        @php
                                            $daftarOrmawaBaku = \App\Models\Ormawa::namaOrmawaBaku();
                                            $nilaiOrmawaSaatIni = (string) ($nilaiAwal[$namaKolom] ?? '');
                                            $pilihanOrmawaAwal = in_array($nilaiOrmawaSaatIni, $daftarOrmawaBaku, true)
                                                ? $nilaiOrmawaSaatIni
                                                : ($nilaiOrmawaSaatIni !== '' ? '__lainnya__' : '');
                                        @endphp
                                        <div
                                            class="space-y-2"
                                            x-data="{
                                                pilihanBaku: @js($pilihanOrmawaAwal),
                                                namaLainnya: @js($pilihanOrmawaAwal === '__lainnya__' ? $nilaiOrmawaSaatIni : ''),
                                                pilihOrmawa() {
                                                    if (this.pilihanBaku === '__lainnya__') {
                                                        nilai['{{ $namaKolom }}'] = this.namaLainnya;
                                                    } else {
                                                        nilai['{{ $namaKolom }}'] = this.pilihanBaku;
                                                    }
                                                    ubahField('{{ $namaKolom }}');
                                                }
                                            }"
                                        >
                                            <select
                                                x-model="pilihanBaku"
                                                @change="pilihOrmawa()"
                                                @blur="sentuhField('{{ $namaKolom }}')"
                                                :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                                :class="galat('{{ $namaKolom }}') ? 'border-milano bg-milano-subtle/20' : 'border-slate-warm bg-surface'"
                                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano transition-all"
                                            >
                                                <option value="">-- Pilih Nama Organisasi Mahasiswa --</option>
                                                @foreach($daftarOrmawaBaku as $namaBaku)
                                                    <option value="{{ $namaBaku }}">{{ $namaBaku }}</option>
                                                @endforeach
                                                <option value="__lainnya__">Lainnya (Isi Nama Ormawa)</option>
                                            </select>
                                            <input
                                                type="text"
                                                x-show="pilihanBaku === '__lainnya__'"
                                                x-cloak
                                                x-model="namaLainnya"
                                                @input="pilihOrmawa()"
                                                @blur="sentuhField('{{ $namaKolom }}')"
                                                placeholder="Ketik nama organisasi mahasiswa lainnya..."
                                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano transition-all"
                                            >
                                            <input type="hidden" name="{{ $namaKolom }}" :value="nilai['{{ $namaKolom }}']">
                                            <p class="text-[11px] text-carbon-muted">Pilih nama baku organisasi mahasiswa agar identitas tersinkronisasi setelah SK kepengurusan diverifikasi.</p>
                                        </div>
                                    @else
                                        <input 
                                            type="text" 
                                            name="{{ $namaKolom }}" 
                                            x-model="nilai['{{ $namaKolom }}']"
                                            placeholder="{{ $isKolomIpk ? 'Contoh: 3.75' : 'Ketik '.strtolower($kolom->label).'...' }}"
                                            @if($namaKolom === 'no_hp')
                                                inputmode="numeric" maxlength="13" pattern="[0-9]*" autocomplete="off"
                                            @elseif($isKolomIpk)
                                                inputmode="decimal" maxlength="4" autocomplete="off"
                                                @keydown="blokirNonDesimalTitik($event)"
                                            @endif
                                            @blur="sentuhField('{{ $namaKolom }}')"
                                            @input="ubahField('{{ $namaKolom }}')"
                                            :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                            :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                            class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] focus:border-[#BB080B] transition-all"
                                        >
                                        @if($isKolomIpk)
                                            <p class="text-[11px] text-neutral-500">Gunakan titik (.) sebagai pemisah desimal</p>
                                        @endif
                                    @endif
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Teks Panjang (Area Teks) -->
                            @elseif($kolom->tipe_kolom->value === 'area_teks' || $kolom->tipe_kolom->value === 'teks_panjang')
                                @if($namaKolom === 'mata_kuliah' && $isLayananRemedial)
                                    <div class="space-y-3 md:col-span-2 border-t border-slate-warm/60 pt-4" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-carbon">
                                                    {{ $kolom->label }}
                                                    @if($kolom->wajib) <span class="text-milano font-bold" aria-hidden="true">*</span> @endif
                                                </label>
                                                <p class="text-xs text-carbon-muted">
                                                    Isi kode MK (wajib), nama mata kuliah, nilai lama (B- s.d. E), dan bobot SKS (1 sampai 3 per mata kuliah, maksimal 4 mata kuliah / akumulasi 9 SKS).
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                @click="tambahRincianMk('{{ $namaKolom }}')"
                                                x-show="rincianMkList.length < 4"
                                                class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold bg-status-info text-surface hover:bg-status-info/90 transition-colors"
                                            >
                                                + Tambah Mata Kuliah
                                            </button>
                                        </div>
                                        <div class="space-y-3">
                                            <template x-for="(mk, idx) in rincianMkList" :key="idx">
                                                <div class="p-3 rounded-xl border border-slate-warm bg-carrara/30 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-start">
                                                    <div class="sm:col-span-3 space-y-1">
                                                        <label :for="'rincian-mk-kode-' + idx" class="block text-xs font-semibold text-carbon-body">
                                                            Kode MK <span class="text-milano" aria-hidden="true">*</span>
                                                        </label>
                                                        <input
                                                            :id="'rincian-mk-kode-' + idx"
                                                            type="text"
                                                            :name="'rincian_mk[' + idx + '][kode]'"
                                                            x-model="mk.kode"
                                                            @input="sinkronRincianMk('{{ $namaKolom }}', false)"
                                                            @blur="sentuhField('{{ $namaKolom }}')"
                                                            placeholder="Contoh: IF201"
                                                            :aria-invalid="(galat('{{ $namaKolom }}') && kosong(mk.kode)) ? 'true' : 'false'"
                                                            :class="(galat('{{ $namaKolom }}') && kosong(mk.kode)) ? 'border-milano bg-milano-subtle/20' : 'border-slate-warm bg-surface'"
                                                            class="w-full min-h-[38px] px-3 py-2 rounded-lg border text-xs font-mono uppercase text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                                        >
                                                    </div>
                                                    <div class="sm:col-span-4 space-y-1">
                                                        <label :for="'rincian-mk-nama-' + idx" class="block text-xs font-semibold text-carbon-body">
                                                            Nama Mata Kuliah <span class="text-milano" aria-hidden="true">*</span>
                                                        </label>
                                                        <input
                                                            :id="'rincian-mk-nama-' + idx"
                                                            type="text"
                                                            :name="'rincian_mk[' + idx + '][nama]'"
                                                            x-model="mk.nama"
                                                            @input="sinkronRincianMk('{{ $namaKolom }}', false)"
                                                            @blur="sentuhField('{{ $namaKolom }}')"
                                                            placeholder="Contoh: Kalkulus Dasar"
                                                            :aria-invalid="(galat('{{ $namaKolom }}') && kosong(mk.nama)) ? 'true' : 'false'"
                                                            :class="(galat('{{ $namaKolom }}') && kosong(mk.nama)) ? 'border-milano bg-milano-subtle/20' : 'border-slate-warm bg-surface'"
                                                            class="w-full min-h-[38px] px-3 py-2 rounded-lg border text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                                        >
                                                    </div>
                                                    <div class="sm:col-span-2 space-y-1">
                                                        <label :for="'rincian-mk-nilai-' + idx" class="block text-xs font-semibold text-carbon-body">
                                                            Nilai Lama
                                                        </label>
                                                        <select
                                                            :id="'rincian-mk-nilai-' + idx"
                                                            :name="'rincian_mk[' + idx + '][nilai_lama]'"
                                                            x-model="mk.nilai_lama"
                                                            @change="sinkronRincianMk('{{ $namaKolom }}', false)"
                                                            class="w-full min-h-[38px] px-2.5 py-2 rounded-lg border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                                        >
                                                            <option value="">Pilih</option>
                                                            <option value="B-">B-</option>
                                                            <option value="C+">C+</option>
                                                            <option value="C">C</option>
                                                            <option value="D">D</option>
                                                            <option value="E">E</option>
                                                        </select>
                                                    </div>
                                                    <div class="sm:col-span-2 space-y-1">
                                                        <label :for="'rincian-mk-sks-' + idx" class="block text-xs font-semibold text-carbon-body">
                                                            SKS (1&ndash;3) <span class="text-milano" aria-hidden="true">*</span>
                                                        </label>
                                                        <input
                                                            :id="'rincian-mk-sks-' + idx"
                                                            type="number"
                                                            min="1"
                                                            max="3"
                                                            step="1"
                                                            inputmode="numeric"
                                                            autocomplete="off"
                                                            :name="'rincian_mk[' + idx + '][sks]'"
                                                            x-model="mk.sks"
                                                            @keydown="blokirNonAngkaBulat($event)"
                                                            @input="ubahSksRincianMk(idx, '{{ $namaKolom }}')"
                                                            @change="ubahSksRincianMk(idx, '{{ $namaKolom }}')"
                                                            @blur="sentuhField('{{ $namaKolom }}'); sentuhField('total_sks')"
                                                            placeholder="1-3"
                                                            :aria-invalid="sksBarisTidakSah(mk, '{{ $namaKolom }}') ? 'true' : 'false'"
                                                            :class="sksBarisTidakSah(mk, '{{ $namaKolom }}') ? 'border-milano bg-milano-subtle/20' : 'border-slate-warm bg-surface'"
                                                            class="w-full min-h-[38px] px-3 py-2 rounded-lg border text-xs tabular-nums text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                                        >
                                                    </div>
                                                    <div class="sm:col-span-1 flex sm:flex-col sm:items-center justify-end sm:pt-5">
                                                        <button
                                                            type="button"
                                                            @click="hapusRincianMk(idx, '{{ $namaKolom }}')"
                                                            x-show="rincianMkList.length > 1"
                                                            :aria-label="'Hapus mata kuliah baris ' + (idx + 1)"
                                                            class="min-h-[38px] px-2 text-xs font-semibold text-milano hover:underline"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                        <input type="hidden" name="mata_kuliah" :value="JSON.stringify(rincianMkList)">
                                        <p class="text-xs text-carbon-muted tabular-nums">
                                            Estimasi biaya: <strong class="text-carbon" x-text="formatRupiahRemedial()">Rp {{ number_format($totalSksRemedialAwal * $tarifRemedialPerSks, 0, ',', '.') }}</strong>
                                            (Rp {{ number_format($tarifRemedialPerSks, 0, ',', '.') }}/SKS &middot; Maksimal 9 SKS)
                                        </p>
                                        <x-galat-kolom :nama="$namaKolom" />
                                    </div>
                                @else
                                <div class="space-y-1.5 md:col-span-2" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <textarea 
                                        name="{{ $namaKolom }}" 
                                        rows="3"
                                        x-model="nilai['{{ $namaKolom }}']"
                                        placeholder="Ketik rincian {{ strtolower($kolom->label) }}..."
                                        @blur="sentuhField('{{ $namaKolom }}')"
                                        @input="ubahField('{{ $namaKolom }}')"
                                        :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                        :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] focus:border-[#BB080B] transition-all"
                                    ></textarea>
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>
                                @endif

                            <!-- Kolom Pilihan Dropdown -->
                            @elseif($kolom->tipe_kolom->value === 'pilihan')
                                <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    @if($isLayananCuti && $namaKolom === 'durasi_semester')
                                        <input
                                            type="text"
                                            name="{{ $namaKolom }}"
                                            value="1 Semester"
                                            readonly
                                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-700 text-xs font-semibold cursor-not-allowed focus:outline-none"
                                        >
                                        <p class="text-[11px] text-neutral-500">Tetap 1 Semester per pengajuan (akumulasi maksimal 2 Semester).</p>
                                    @else
                                        <select 
                                            name="{{ $namaKolom }}" 
                                            x-model="nilai['{{ $namaKolom }}']"
                                            @change="sentuhField('{{ $namaKolom }}'); ubahField('{{ $namaKolom }}')"
                                            @blur="sentuhField('{{ $namaKolom }}')"
                                            :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                            :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                            class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                        >
                                            <option value="">-- Pilih {{ $kolom->label }} --</option>
                                            @if($namaKolom === 'ormawa_id')
                                                @foreach(\App\Models\Ormawa::opsiTerverifikasi() as $ormawaId => $ormawaNama)
                                                    <option value="{{ $ormawaId }}" {{ (string) ($nilaiAwal[$namaKolom] ?? '') === (string) $ormawaId ? 'selected' : '' }}>{{ $ormawaNama }}</option>
                                                @endforeach
                                            @else
                                                @foreach($kolom->opsiPilihan() as $opsi)
                                                    <option value="{{ $opsi }}" {{ ($nilaiAwal[$namaKolom] ?? '') === $opsi ? 'selected' : '' }}>{{ $opsi }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                        @if($namaKolom === 'ormawa_id')
                                            <p class="text-[11px] text-neutral-500">Hanya Ormawa dengan SK kepengurusan terverifikasi. Surat pengantar Ormawa tetap diunggah/diisi seperti biasa.</p>
                                        @endif
                                    @endif
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Pilih Dosen -->
                            @elseif($kolom->tipe_kolom->value === 'pilih_dosen')
                                <div class="space-y-1.5 md:col-span-2" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'" data-dosen-slot="{{ $namaKolom }}">
                                    @if($adalahYudisium && $namaKolom === 'dosen_pa_id')
                                        <label class="block text-xs font-semibold text-neutral-700">
                                            {{ $kolom->label }}
                                            @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                            <span class="text-[10px] text-neutral-400 font-normal">(Dari Relasi Akademik)</span>
                                        </label>
                                        <input type="hidden" name="dosen_pa_id" value="{{ $dosenPaRelasiId ?? '' }}">
                                        <input
                                            type="text"
                                            value="{{ $dosenPaRelasiNama ?? '' }}"
                                            readonly
                                            placeholder="Belum ada Dosen PA yang dikonfirmasi"
                                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 text-xs font-medium cursor-not-allowed focus:outline-none"
                                        >
                                        @if(! $dosenPaRelasiId)
                                            <p class="text-[11px] text-[#BB080B]">
                                                Relasi Dosen PA wajib dibuat dan dikonfirmasi terlebih dahulu.
                                                <a href="{{ route('dasbor.mahasiswa.ajukan-relasi') }}" class="font-semibold underline hover:text-[#990609]">Ajukan relasi Dosen PA</a>.
                                            </p>
                                        @endif
                                        <x-galat-kolom :nama="$namaKolom" />
                                    @else
                                        <x-pemilih-dosen
                                            :name="$namaKolom"
                                            :label="$kolom->label"
                                            :wajib="$kolom->wajib"
                                            :selected="$nilaiAwal[$namaKolom] ?? null"
                                            :prodi-id="$user->profilMahasiswa?->prodi_id ?? $user->profilDosen?->prodi_id"
                                            x-model="nilai['{{ $namaKolom }}']"
                                            @change="sentuhField('{{ $namaKolom }}'); ubahField('{{ $namaKolom }}'); sinkronEksklusifDosen()"
                                            @blur="sentuhField('{{ $namaKolom }}')"
                                            x-bind:class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : ''"
                                        />
                                        <x-galat-kolom :nama="$namaKolom" />
                                    @endif
                                </div>

                            <!-- Kolom Angka -->
                            @elseif($kolom->tipe_kolom->value === 'angka')
                                @if($isLayananRemedial && $namaKolom === 'total_sks')
                                    <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                        <label for="kolom-{{ $namaKolom }}" class="block text-xs font-semibold text-carbon-body">
                                            {{ $kolom->label }}
                                            @if($kolom->wajib) <span class="text-milano font-bold" aria-hidden="true">*</span> @endif
                                            <span class="text-[11px] text-carbon-muted font-normal">(Otomatis dari Rincian MK)</span>
                                        </label>
                                        <input
                                            id="kolom-{{ $namaKolom }}"
                                            type="number"
                                            name="{{ $namaKolom }}"
                                            x-model="nilai['{{ $namaKolom }}']"
                                            readonly
                                            aria-readonly="true"
                                            :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                            :class="galat('{{ $namaKolom }}') ? 'border-milano bg-milano-subtle/30 text-milano' : 'border-slate-warm bg-carrara/60 text-carbon'"
                                            class="w-full px-3.5 py-2.5 rounded-xl border text-xs font-semibold tabular-nums cursor-not-allowed focus:outline-none"
                                        >
                                        <p class="text-xs text-carbon-muted tabular-nums">
                                            Estimasi biaya: <strong class="text-carbon" x-text="formatRupiahRemedial()">Rp {{ number_format($totalSksRemedialAwal * $tarifRemedialPerSks, 0, ',', '.') }}</strong>
                                            (Rp {{ number_format($tarifRemedialPerSks, 0, ',', '.') }}/SKS &middot; Maksimal 9 SKS)
                                        </p>
                                        <x-galat-kolom :nama="$namaKolom" />
                                    </div>
                                @else
                                @php
                                    $ringkasanAngka = $kolom->ringkasanAturan();
                                    $minAngka = $namaKolom === 'jumlah_anggota' ? $layanan->batasAnggota()['min'] : $ringkasanAngka['min'];
                                    $maxAngka = $namaKolom === 'jumlah_anggota' ? $layanan->batasAnggota()['max'] : $ringkasanAngka['max'];
                                    $stepAngka = ($namaKolom === 'jumlah_anggota' || $ringkasanAngka['bulat']) ? '1' : 'any';
                                @endphp
                                <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="number" 
                                        name="{{ $namaKolom }}" 
                                        @if($minAngka !== null) min="{{ $minAngka }}" @endif
                                        @if($maxAngka !== null) max="{{ $maxAngka }}" @endif
                                        step="{{ $stepAngka }}"
                                        @if($minAngka !== null && $minAngka >= 0)
                                            @keydown="blokirAngkaNegatif($event, {{ ($namaKolom === 'jumlah_anggota' || $ringkasanAngka['bulat']) ? 'true' : 'false' }})"
                                        @endif
                                        x-model="nilai['{{ $namaKolom }}']"
                                        @blur="sentuhField('{{ $namaKolom }}')"
                                        @input="ubahField('{{ $namaKolom }}'); sinkronDariJumlah('{{ $namaKolom }}')"
                                        :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                        :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    >
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>
                                @endif

                            <!-- Kolom Tanggal -->
                            {{-- Jangan pakai x-model bersama Flatpickr altInput: Alpine menimpa nilai Y-m-d menjadi kosong saat submit draf. --}}
                            @elseif($kolom->tipe_kolom->value === 'tanggal')
                                <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="text" 
                                        name="{{ $namaKolom }}" 
                                        value="{{ $nilaiAwal[$namaKolom] ?? '' }}"
                                        x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                            onChange: (_d, str) => {
                                                nilai['{{ $namaKolom }}'] = str;
                                                sentuhField('{{ $namaKolom }}');
                                                ubahField('{{ $namaKolom }}');
                                            }
                                        })"
                                        @blur="sentuhField('{{ $namaKolom }}')"
                                        :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                        :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    >
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Rentang Tanggal -->
                            @elseif($kolom->tipe_kolom->value === 'rentang_tanggal')
                                <div class="space-y-1.5 md:col-span-2" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <span class="text-[11px] text-neutral-500 mb-1 block">Tanggal Mulai:</span>
                                            <input 
                                                type="text" 
                                                name="{{ $namaKolom }}_mulai" 
                                                value="{{ $nilaiAwal[$namaKolom . '_mulai'] ?? '' }}"
                                                x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                                    onChange: (_d, str) => {
                                                        nilai['{{ $namaKolom }}_mulai'] = str;
                                                        sentuhField('{{ $namaKolom }}');
                                                        ubahField('{{ $namaKolom }}');
                                                    }
                                                })"
                                                @blur="sentuhField('{{ $namaKolom }}')"
                                                :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                class="w-full px-3 py-2 rounded-xl border text-xs"
                                            >
                                        </div>
                                        <div>
                                            <span class="text-[11px] text-neutral-500 mb-1 block">Tanggal Selesai:</span>
                                            <input 
                                                type="text" 
                                                name="{{ $namaKolom }}_selesai" 
                                                value="{{ $nilaiAwal[$namaKolom . '_selesai'] ?? '' }}"
                                                x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                                    onChange: (_d, str) => {
                                                        nilai['{{ $namaKolom }}_selesai'] = str;
                                                        sentuhField('{{ $namaKolom }}');
                                                        ubahField('{{ $namaKolom }}');
                                                    }
                                                })"
                                                @blur="sentuhField('{{ $namaKolom }}')"
                                                :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                class="w-full px-3 py-2 rounded-xl border text-xs"
                                            >
                                        </div>
                                    </div>
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Anggota Kelompok (2 - 6 Orang) -->
                            @elseif($kolom->tipe_kolom->value === 'anggota_kelompok')
                                <div class="space-y-3 md:col-span-2 border-t border-[#C9C5BE]/60 pt-4" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <label class="block text-xs font-bold text-[#191919]">
                                                {{ $kolom->label }} ({{ $layanan->batasAnggota()['min'] }} sampai {{ $layanan->batasAnggota()['max'] }} Orang)
                                                @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                            </label>
                                            <p class="text-[11px] text-neutral-500">Ketua kelompok wajib terdaftar di baris pertama.</p>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="tambahAnggota('{{ $namaKolom }}')"
                                            x-show="anggotaList.length < batasAnggota.max"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#1B4D89] text-white hover:bg-[#153D6D]"
                                        >
                                            + Tambah Anggota
                                        </button>
                                    </div>

                                    <div class="space-y-3">
                                        <template x-for="(anggota, idx) in anggotaList" :key="idx">
                                            <div class="p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/30 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                                <span class="text-xs font-bold text-neutral-500 w-6 shrink-0" x-text="idx + 1 + '.'"></span>
                                                <input 
                                                    type="text" 
                                                    :name="'anggota_kelompok[' + idx + '][nama]'" 
                                                    x-model="anggota.nama" 
                                                    placeholder="Nama Mahasiswa..." 
                                                    @input="ubahField('{{ $namaKolom }}')"
                                                    @blur="sentuhField('{{ $namaKolom }}')"
                                                    :class="galat('{{ $namaKolom }}') && kosong(anggota.nama) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                    class="flex-1 px-3 py-1.5 rounded-lg border text-xs"
                                                >
                                                <input 
                                                    type="text" 
                                                    :name="'anggota_kelompok[' + idx + '][nim]'" 
                                                    x-model="anggota.nim" 
                                                    placeholder="NIM..." 
                                                    inputmode="numeric"
                                                    @input="ubahField('{{ $namaKolom }}')"
                                                    @blur="sentuhField('{{ $namaKolom }}')"
                                                    :class="galat('{{ $namaKolom }}') && !/^\d{1,20}$/.test(String(anggota.nim || '').trim()) ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                    class="w-32 px-3 py-1.5 rounded-lg border text-xs font-mono"
                                                >
                                                <button 
                                                    type="button" 
                                                    @click="hapusAnggota(idx, '{{ $namaKolom }}')" 
                                                    x-show="idx > 0 && anggotaList.length > batasAnggota.min"
                                                    class="text-xs text-red-600 hover:underline px-2 py-1 shrink-0"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <!-- Tombol Navigasi Langkah 1 -->
                    <div class="flex items-center justify-between pt-4 border-t border-[#C9C5BE]/60">
                        <button 
                            type="submit" 
                            data-draf="true"
                            formaction="{{ $urlDraf }}"
                            @disabled($kuotaCutiHabis)
                            class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] transition-colors {{ $kuotaCutiHabis ? 'opacity-50 cursor-not-allowed' : '' }}"
                        >
                            Simpan Draf Saja
                        </button>

                        <button 
                            type="button" 
                            @click="lanjut(1)"
                            @disabled($kuotaCutiHabis)
                            class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs {{ $kuotaCutiHabis ? 'opacity-50 cursor-not-allowed' : '' }}"
                        >
                            Lanjutkan ke Tahap Berikutnya &rarr;
                        </button>
                    </div>
                </div>
            </div>
            @endunless

            <!-- ================= LANGKAH 2: PERSYARATAN BERKAS (JIKA ADA) ================= -->
            @if($hasPersyaratan)
                <div x-show="yudisiumBerkasSaja ? langkahAktif === 1 : langkahAktif === 2" x-cloak class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-6">
                        <div class="border-b border-[#C9C5BE]/60 pb-3">
                            <h2 class="text-base font-bold text-[#191919]">Unggah Berkas Persyaratan</h2>
                            <p class="text-xs text-neutral-500">
                                Unggah dokumen pendukung sesuai format dan ukuran batas maksimal yang ditentukan.
                            </p>
                        </div>

                        @if($butuhAlurTtdLuar && $persyaratanPascaPersetujuan->isNotEmpty())
                            <div class="p-4 rounded-xl bg-[#EBF3FC] border border-[#BCD8FA] text-xs text-[#1B4D89] space-y-1">
                                <p class="font-bold">{{ $konfigTtdLuar['judul_info_langkah_2'] ?? 'Tahap Unggah Berkas Awal — Belum Perlu Scan Formulir TTD Luar' }}</p>
                                <p class="text-[#403E3B] leading-relaxed">
                                    {{ $konfigTtdLuar['deskripsi_info_langkah_2'] ?? 'Cukup unggah berkas syarat awal terlebih dahulu. Dokumen ber-TTD Dekan akan diterbitkan pada langkah Kirim Persetujuan untuk dilengkapi tanda tangan pihak eksternal, lalu dipindai dan diunggah kembali.' }}
                                </p>
                            </div>
                        @endif

                        <div class="space-y-4">
                            @foreach($persyaratanPemohon as $syarat)
                                @if($adalahYudisium && in_array($syarat->kode_slot, ['bukti_upload_repositori', \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA], true))
                                    @continue
                                @endif
                                @php
                                    $berkasSyarat = $pengajuan?->berkasAktif?->firstWhere('persyaratan_id', $syarat->id);
                                    $kunciBerkas = 'berkas_' . $syarat->kode_slot;
                                    $atributKondisiBerkas = empty($syarat->kondisi_kolom) ? '' : "x-show=\"kolomAktif('{$kunciBerkas}')\" x-cloak";
                                    $statusSyaratItem = $statusPersyaratanMap[$syarat->id] ?? null;
                                    $butirPerluRevisi = $isModeRevisi && $statusSyaratItem?->status === \App\Enums\StatusPersyaratan::Ditolak;
                                @endphp
                                <div
                                    {!! $atributKondisiBerkas !!}
                                    :data-field-error="galat('{{ $kunciBerkas }}') ? 'true' : 'false'"
                                    @if($butirPerluRevisi) class="p-4 rounded-xl border border-[#F7DCB0] bg-[#FEF7E8]/50 space-y-3" @endif
                                >
                                    @if($butirPerluRevisi)
                                        <div class="space-y-1.5">
                                            <div class="flex items-center gap-2">
                                                <x-badge status="perlu_revisi" ukuran="sm" />
                                                <span class="text-[11px] font-semibold text-[#945B00]">Silakan ganti berkas ini sesuai catatan verifikator:</span>
                                            </div>
                                            @if($statusSyaratItem?->catatan_revisi)
                                                <div class="text-xs p-2.5 rounded-lg bg-white text-[#945B00] border border-[#F7DCB0]">
                                                    <strong>Catatan Revisi:</strong> {{ $statusSyaratItem->catatan_revisi }}
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if($adalahYudisium && $syarat->kode_slot === 'bukti_turnitin')
                                        @php $penTurnitin = $pengajuan?->penilaianPa?->firstWhere('persyaratan_id', $syarat->id); @endphp
                                        <div class="p-4 rounded-xl border border-[#C9C5BE] bg-white space-y-2">
                                            <label class="block text-sm font-medium">
                                                Uji Plagiasi Turnitin — pilih dari pengajuan Layanan 13 Anda
                                                <span class="ml-1 text-[10px] font-semibold uppercase tracking-wide text-neutral-500">(Opsional)</span>
                                            </label>
                                            @if(! $pengajuan)
                                                <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                                    Simpan draf pengajuan yudisium terlebih dahulu sebelum memilih bukti Turnitin.
                                                </p>
                                                <button type="button" disabled class="px-4 py-2 rounded-lg bg-neutral-300 text-neutral-500 text-xs font-semibold cursor-not-allowed">
                                                    Pilih Bukti Ini
                                                </button>
                                            @else
                                                <form method="POST" action="{{ route('dasbor.mahasiswa.yudisium.pilih-turnitin', $pengajuan) }}" class="space-y-2">
                                                    @csrf
                                                    <select name="pengajuan_turnitin_id" class="w-full border border-[#C9C5BE] rounded-lg px-3 py-2 text-sm">
                                                        <option value="">— Lewati / belum memilih —</option>
                                                        @foreach($daftarTurnitin as $item)
                                                            <option value="{{ $item['pengajuan']->id }}" @disabled(!$item['layak']) @selected($pendaftaranYudisium?->pengajuan_turnitin_id == $item['pengajuan']->id)>
                                                                {{ $item['pengajuan']->nomor_tiket }} — {{ $item['judul'] ?: 'Tanpa judul' }} @if(!$item['layak']) ({{ $item['alasan_tidak_layak'] }}) @endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @foreach($daftarTurnitin as $item)
                                                        @if($item['peringatan_judul'])
                                                            <p class="text-xs text-amber-700">Peringatan: judul Turnitin berbeda dari judul skripsi yudisium.</p>
                                                        @endif
                                                    @endforeach
                                                    @if($penTurnitin)
                                                        <p class="text-xs">Penilaian PA: <strong>{{ $penTurnitin->status }}</strong> @if($penTurnitin->catatan) — {{ $penTurnitin->catatan }} @endif</p>
                                                    @endif
                                                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#191919] text-white text-xs font-semibold">Pilih Bukti Ini</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                    @php
                                        $isTemplateDinamis = (
                                            ($syarat->kode_slot === 'aktif_formulir_ttd' && $layanan->kode === '11')
                                            || ($syarat->kode_slot === 'cuti_formulir_ttd' && $layanan->kode === '10')
                                            || ($syarat->kode_slot === 'pindah_formulir_paraf' && $layanan->kode === '12')
                                        );
                                        $adalahSlotSuratPersetujuan = $adalahYudisium
                                            && $syarat->kode_slot === \App\Services\YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN;
                                        $adalahSuratPersetujuanSiapUnduh = $adalahSlotSuratPersetujuan
                                            && $yudisiumSiapFakultas
                                            && $pengajuan
                                            && $tahapYudisiumAwal === \App\Enums\TahapYudisium::SiapDiajukan->value;
                                        $punyaTemplate = $isTemplateDinamis || $syarat->templateUntuk($user) !== null;
                                        $punyaPratinjauTemplate = $isTemplateDinamis || ($punyaTemplate && $syarat->templatePratinjauUntuk($user) !== null);
                                        $paramTemplate = ($isTemplateDinamis && $pengajuan)
                                            ? ['persyaratan' => $syarat, 'pengajuan' => $pengajuan->id]
                                            : $syarat;
                                        $urlTemplateUnduh = $adalahSuratPersetujuanSiapUnduh
                                            ? route('dasbor.mahasiswa.yudisium.unduh-surat', $pengajuan)
                                            : ($punyaTemplate ? route('layanan.template-unduh', $paramTemplate) : null);
                                        $urlTemplateLihat = $adalahSuratPersetujuanSiapUnduh
                                            ? null
                                            : ($punyaPratinjauTemplate ? route('layanan.template-lihat', $paramTemplate) : null);
                                    @endphp
                                    @if($adalahSlotSuratPersetujuan)
                                        <div class="rounded-2xl border {{ $berkasSyarat ? 'border-[#B6DFCA] bg-[#EAF5ED]/60' : 'border-[#F7DCB0] bg-[#FEF7E8]/60' }} p-4 space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-sm font-bold text-[#191919]">{{ $syarat->nama_persyaratan }}</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $berkasSyarat ? 'bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]' : 'bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]' }}">
                                                        {{ $berkasSyarat ? 'Terisi Otomatis' : 'Menunggu Pengesahan' }}
                                                    </span>
                                                </div>
                                            </div>
                                            <p class="text-xs text-[#403E3B]">{{ $syarat->deskripsi }}</p>
                                            @if($berkasSyarat)
                                                <x-unggah-berkas
                                                    :persyaratan="$syarat"
                                                    :berkas="$berkasSyarat"
                                                    label=""
                                                    :tampilkan-deskripsi="false"
                                                    :dapat-diedit="false"
                                                    :template-dinamis="false"
                                                    :template-lihat-url="null"
                                                    :template-url="null"
                                                />
                                            @endif
                                        </div>
                                    @elseif($adalahYudisium && $syarat->kode_slot === 'bukti_bayar_yudisium')
                                        @php
                                            $pengaturanBayarYudisium = app(\App\Services\PengaturanService::class);
                                            $biayaYudisiumAktif = $pengaturanBayarYudisium->biayaYudisium();
                                            $rekeningFakultasYudisium = $pengaturanBayarYudisium->rekeningYudisium();
                                            $keteranganBayarYudisium = $pengaturanBayarYudisium->keteranganBayarYudisium();
                                        @endphp
                                        <div class="rounded-2xl border border-[#C9C5BE] bg-white p-4 space-y-3">
                                            <div class="space-y-0.5">
                                                <label class="block text-sm font-medium text-[#191919]">
                                                    Bukti Struk Bayar Yudisium Rp {{ number_format($biayaYudisiumAktif, 0, ',', '.') }}
                                                    @if($syarat->wajib)
                                                        <span class="text-[#BB080B] font-semibold" aria-hidden="true">*</span>
                                                    @endif
                                                </label>
                                                <p class="text-xs text-neutral-500 leading-relaxed">{{ $keteranganBayarYudisium }}</p>
                                            </div>

                                            <div class="p-4 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-2.5 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[#C9C5BE]/60">
                                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#66625C]">Nominal Pembayaran</span>
                                                    <span class="text-sm sm:text-base font-extrabold text-[#191919] tabular-nums">
                                                        Rp {{ number_format($biayaYudisiumAktif, 0, ',', '.') }}
                                                    </span>
                                                </div>

                                                <div class="space-y-1">
                                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#66625C]">Transfer ke Rekening Fakultas</p>
                                                    <p class="font-bold text-[#191919] text-sm">{{ $rekeningFakultasYudisium['nama_bank'] }}</p>
                                                    <div class="flex flex-wrap items-center gap-2.5">
                                                        <span class="font-mono font-extrabold text-sm sm:text-base text-[#191919] tabular-nums">{{ $rekeningFakultasYudisium['nomor_rekening'] }}</span>
                                                        <x-tombol-salin
                                                            :nilai="$rekeningFakultasYudisium['nomor_rekening']"
                                                            :hanya-angka="true"
                                                            aria-label="Salin nomor rekening fakultas"
                                                        />
                                                    </div>
                                                    <p class="text-[#403E3B]">Atas Nama: <strong class="text-[#191919]">{{ $rekeningFakultasYudisium['atas_nama_rekening'] }}</strong></p>
                                                </div>
                                            </div>

                                            <x-unggah-berkas
                                                :persyaratan="$syarat"
                                                :berkas="$berkasSyarat"
                                                label=""
                                                :tampilkan-deskripsi="false"
                                                :dapat-diedit="true"
                                                :template-dinamis="false"
                                                :template-lihat-url="null"
                                                :template-url="null"
                                                :unggah-url="route('berkas.unggah', array_filter([
                                                    'persyaratan' => $syarat->id,
                                                    'pengajuan' => $pengajuan?->id,
                                                ]))"
                                                :hapus-url="$berkasSyarat ? route('berkas.hapus', $berkasSyarat) : null"
                                            />
                                        </div>
                                    @elseif(($layanan->kode === '10' || $layanan->slug === 'cuti-akademik') && $syarat->kode_slot === 'cuti_bukti_bayar_25')
                                        @php
                                            $pengaturanCutiData = $pengaturanCuti ?? null;
                                            $prodiIdMhsCuti = $user?->profilMahasiswa?->prodi_id;
                                            $biayaCutiAktif = (int) ($pengaturanCutiData['tarif_per_semester']
                                                ?? app(\App\Services\PengaturanService::class)->biayaCutiUntukProdi($prodiIdMhsCuti !== null ? (int) $prodiIdMhsCuti : null));
                                            $prodiNamaCuti = (string) ($pengaturanCutiData['prodi_nama'] ?? $user?->profilMahasiswa?->prodi?->nama ?? '');
                                            $rekeningCutiAktif = $pengaturanCutiData['rekening'] ?? app(\App\Services\PengaturanService::class)->rekeningCuti();
                                        @endphp
                                        <div class="rounded-2xl border border-slate-warm bg-surface p-4 space-y-3">
                                            <div class="space-y-0.5">
                                                <label class="block text-sm font-medium text-carbon">
                                                    {{ $syarat->nama_persyaratan }}
                                                    @if($syarat->wajib)
                                                        <span class="text-milano font-semibold" aria-hidden="true">*</span>
                                                    @endif
                                                </label>
                                            </div>

                                            <div class="p-4 rounded-xl bg-carrara/50 border border-slate-warm space-y-2.5 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-subtle">
                                                    <div>
                                                        <span class="text-xs font-bold uppercase tracking-wider text-carbon-muted block">Nominal Biaya Cuti / Semester</span>
                                                        @if($prodiNamaCuti !== '')
                                                            <span class="text-xs text-carbon-muted">Tarif Program Studi {{ $prodiNamaCuti }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-sm sm:text-base font-extrabold text-carbon tabular-nums">
                                                        Rp {{ number_format($biayaCutiAktif, 0, ',', '.') }}
                                                    </span>
                                                </div>

                                                <div class="space-y-1">
                                                    <p class="text-xs font-bold uppercase tracking-wider text-carbon-muted">Rekening Tujuan Transfer</p>
                                                    <p class="font-bold text-carbon text-sm">{{ $rekeningCutiAktif['nama_bank'] }}</p>
                                                    <div class="flex flex-wrap items-center gap-2.5">
                                                        <span class="font-mono font-extrabold text-sm sm:text-base text-carbon tabular-nums">{{ $rekeningCutiAktif['nomor_rekening'] }}</span>
                                                        <x-tombol-salin
                                                            :nilai="$rekeningCutiAktif['nomor_rekening']"
                                                            :hanya-angka="true"
                                                            aria-label="Salin nomor rekening cuti akademik"
                                                        />
                                                    </div>
                                                    <p class="text-carbon-body">Atas Nama: <strong class="text-carbon">{{ $rekeningCutiAktif['atas_nama_rekening'] }}</strong></p>
                                                </div>
                                            </div>

                                            <x-unggah-berkas
                                                :persyaratan="$syarat"
                                                :berkas="$berkasSyarat"
                                                label=""
                                                :tampilkan-deskripsi="false"
                                                :dapat-diedit="true"
                                                :template-dinamis="false"
                                                :template-lihat-url="null"
                                                :template-url="null"
                                                :unggah-url="route('berkas.unggah', array_filter([
                                                    'persyaratan' => $syarat->id,
                                                    'pengajuan' => $pengajuan?->id,
                                                ]))"
                                                :hapus-url="$berkasSyarat ? route('berkas.hapus', $berkasSyarat) : null"
                                            />
                                        </div>
                                    @elseif($isLayananRemedial && $syarat->kode_slot === \App\Services\RemedialService::SLOT_FORMULIR)
                                        @php
                                            $urlPratinjauRemedialSlot = route($rutePrefix.'.ajukan.pratinjau', $layanan->slug);
                                        @endphp
                                        <div class="rounded-2xl border border-status-success-border bg-status-success-bg/60 p-4 space-y-2.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-carbon">{{ $syarat->nama_persyaratan }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-status-success-bg text-status-success border-status-success-border">
                                                    Otomatis dari Sistem
                                                </span>
                                            </div>
                                            <p class="text-xs text-carbon-body leading-relaxed">
                                                Anda <strong>tidak perlu mengunggah manual</strong> Formulir Pendaftaran Remedial. Formulir PDF dengan tanda tangan digital Mahasiswa akan diterbitkan otomatis saat Anda mengirim permohonan, kemudian menunggu pengesahan digital Ketua Program Studi.
                                            </p>
                                            <div class="pt-1">
                                                <button
                                                    type="submit"
                                                    formtarget="_blank"
                                                    formaction="{{ $urlPratinjauRemedialSlot }}"
                                                    name="jenis_pratinjau"
                                                    value="utama"
                                                    data-pratinjau="true"
                                                    class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl border border-status-success-border bg-surface text-status-success text-xs font-semibold hover:bg-status-success-bg transition-colors"
                                                >
                                                    Pratinjau Formulir Remedial (PDF)
                                                </button>
                                            </div>
                                        </div>
                                    @elseif($isLayananRemedial && $syarat->kode_slot === \App\Services\RemedialService::SLOT_BUKTI_BAYAR)
                                        <div class="rounded-2xl border border-slate-warm bg-surface p-4 space-y-3">
                                            <div class="space-y-0.5">
                                                <label class="block text-sm font-semibold text-carbon">
                                                    {{ $syarat->nama_persyaratan }}
                                                    @if($syarat->wajib)
                                                        <span class="text-milano font-semibold" aria-hidden="true">*</span>
                                                    @endif
                                                </label>
                                                <p class="text-xs text-carbon-muted leading-relaxed">
                                                    Transfer biaya ujian remedial sesuai total SKS yang diprogramkan, lalu unggah bukti transfernya.
                                                </p>
                                            </div>

                                            <div class="p-4 rounded-xl bg-carrara/50 border border-slate-warm space-y-2.5 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-subtle">
                                                    <div>
                                                        <span class="text-xs font-bold uppercase tracking-wider text-carbon-muted block">Total Nominal Transfer</span>
                                                        <span class="text-xs text-carbon-muted tabular-nums" x-text="hitungTotalSksRemedial() + ' SKS × Rp {{ number_format($tarifRemedialPerSks, 0, ',', '.') }}'">
                                                            {{ $totalSksRemedialAwal }} SKS &times; Rp {{ number_format($tarifRemedialPerSks, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                    <span class="text-sm sm:text-base font-extrabold text-carbon tabular-nums" x-text="formatRupiahRemedial()">
                                                        Rp {{ number_format($totalSksRemedialAwal * $tarifRemedialPerSks, 0, ',', '.') }}
                                                    </span>
                                                </div>

                                                <div class="space-y-1">
                                                    <p class="text-xs font-bold uppercase tracking-wider text-carbon-muted">Transfer ke Rekening Resmi Fakultas</p>
                                                    <p class="font-bold text-carbon text-sm">{{ $rekeningRemedial['nama_bank'] }}</p>
                                                    <div class="flex flex-wrap items-center gap-2.5">
                                                        <span class="font-mono font-extrabold text-sm sm:text-base text-carbon tabular-nums">{{ $rekeningRemedial['nomor_rekening'] }}</span>
                                                        <x-tombol-salin
                                                            :nilai="$rekeningRemedial['nomor_rekening']"
                                                            :hanya-angka="true"
                                                            aria-label="Salin nomor rekening pembayaran remedial"
                                                        />
                                                    </div>
                                                    <p class="text-carbon-body">Atas Nama: <strong class="text-carbon">{{ $rekeningRemedial['atas_nama_rekening'] }}</strong></p>
                                                </div>
                                            </div>

                                            <x-unggah-berkas
                                                :persyaratan="$syarat"
                                                :berkas="$berkasSyarat"
                                                label=""
                                                :tampilkan-deskripsi="false"
                                                :dapat-diedit="true"
                                                :template-dinamis="false"
                                                :template-lihat-url="null"
                                                :template-url="null"
                                                :unggah-url="route('berkas.unggah', array_filter([
                                                    'persyaratan' => $syarat->id,
                                                    'pengajuan' => $pengajuan?->id,
                                                ]))"
                                                :hapus-url="$berkasSyarat ? route('berkas.hapus', $berkasSyarat) : null"
                                            />
                                        </div>
                                    @elseif($isLayananRemedial && $syarat->kode_slot === \App\Services\RemedialService::SLOT_KTM && $ktmProfilOtomatis !== null)
                                        <div class="rounded-2xl border border-status-success-border bg-status-success-bg/60 p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-carbon">{{ $syarat->nama_persyaratan }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-status-success-bg text-status-success border-status-success-border">
                                                    Diambil Otomatis dari Profil
                                                </span>
                                            </div>
                                            <p class="text-xs text-carbon-body leading-relaxed">
                                                Berkas KTM (<span class="font-medium text-carbon">{{ $ktmProfilOtomatis->nama_asli }}</span>) sudah tersimpan di profil akun Anda dan otomatis dilampirkan saat pengajuan dikirim.
                                            </p>
                                            <div class="flex flex-wrap items-center gap-2.5">
                                                <a
                                                    href="{{ route('berkas.lihat', $ktmProfilOtomatis->id) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-status-success-border bg-surface text-status-success text-xs font-semibold hover:bg-status-success-bg transition-colors"
                                                >
                                                    Lihat KTM Profil
                                                </a>
                                            </div>
                                        </div>
                                    @elseif(($isLayananAktifKembali && $syarat->kode_slot === 'aktif_surat_cuti' && is_array($buktiCutiOtomatis)) || ($isLayananCuti && $syarat->kode_slot === 'cuti_ket_fakultas' && is_array($buktiCutiOtomatis)))
                                        @php
                                            $periodeCutiOtomatis = trim(implode(' ', array_filter([
                                                $buktiCutiOtomatis['semester_mulai'] ?? null,
                                                $buktiCutiOtomatis['tahun_akademik_mulai'] ?? null,
                                            ])));
                                            $urlLihatBuktiOtomatis = null;
                                            if ($berkasSyarat) {
                                                $urlLihatBuktiOtomatis = route('berkas.lihat', $berkasSyarat->id);
                                            } elseif (!empty($buktiCutiOtomatis['berkas_sumber_id'])) {
                                                $urlLihatBuktiOtomatis = route('berkas.lihat', $buktiCutiOtomatis['berkas_sumber_id']);
                                            } elseif (!empty($buktiCutiOtomatis['dokumen_sumber_id'])) {
                                                $urlLihatBuktiOtomatis = route('dokumen.lihat', $buktiCutiOtomatis['dokumen_sumber_id']);
                                            }
                                        @endphp
                                        <div class="rounded-2xl border border-status-success-border bg-status-success-bg/60 p-4 space-y-2.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-carbon">{{ $syarat->nama_persyaratan }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-status-success-bg text-status-success border-status-success-border">
                                                    Terisi Otomatis dari Sistem
                                                </span>
                                            </div>
                                            <p class="text-xs text-carbon-body leading-relaxed">
                                                Bukti riwayat <strong>{{ $buktiCutiOtomatis['label_jenis'] ?? 'Cuti Akademik' }}</strong>
                                                @if($periodeCutiOtomatis !== '') ({{ $periodeCutiOtomatis }}) @endif
                                                @if(!empty($buktiCutiOtomatis['nomor_surat'])) — No. <span class="font-mono font-semibold text-carbon">{{ $buktiCutiOtomatis['nomor_surat'] }}</span> @endif
                                                sudah tercatat resmi di sistem dan otomatis dilampirkan saat pengajuan dikirim. Anda tidak perlu mengunggah ulang berkas ini.
                                            </p>
                                            @if($urlLihatBuktiOtomatis)
                                                <div class="pt-1">
                                                    <a
                                                        href="{{ $urlLihatBuktiOtomatis }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-status-success-border bg-surface text-status-success text-xs font-semibold hover:bg-status-success-bg transition-colors"
                                                    >
                                                        Lihat Dokumen Cuti Resmi
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($isLayananCuti && $syarat->kode_slot === 'cuti_ket_fakultas' && is_array($riwayatCutiOtomatis))
                                        <div class="rounded-2xl border border-status-success-border bg-status-success-bg/60 p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-carbon">{{ $syarat->nama_persyaratan }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border bg-status-success-bg text-status-success border-status-success-border">
                                                    Terverifikasi Otomatis dari Sistem
                                                </span>
                                            </div>
                                            <p class="text-xs text-carbon-body leading-relaxed">
                                                <strong>{{ $riwayatCutiOtomatis['status_label'] ?? 'Belum Pernah Mengambil Cuti Akademik' }}</strong> — {{ $riwayatCutiOtomatis['keterangan_ringkas'] ?? 'Belum ada catatan cuti akademik sebelumnya pada sistem Fakultas.' }} Data riwayat cuti ini otomatis disertakan ke verifikasi Fakultas sehingga Anda <strong>tidak perlu</strong> mencetak atau mengunggah surat keterangan manual.
                                            </p>
                                            <details class="pt-2 border-t border-status-success-border/60 text-xs">
                                                <summary class="cursor-pointer font-semibold text-carbon-body hover:text-carbon select-none">
                                                    Punya surat keterangan riwayat cuti manual dari periode lama? (Opsional)
                                                </summary>
                                                <div class="pt-3">
                                                    <x-unggah-berkas
                                                        :persyaratan="$syarat"
                                                        :berkas="$berkasSyarat"
                                                        label=""
                                                        :tampilkan-deskripsi="false"
                                                        :dapat-diedit="true"
                                                        :template-dinamis="$isTemplateDinamis"
                                                        :template-lihat-url="$urlTemplateLihat"
                                                        :template-url="$urlTemplateUnduh"
                                                        :template-lihat-post-url="$isTemplateDinamis ? route('layanan.template-lihat.dinamis', $syarat) : null"
                                                        :template-unduh-post-url="$isTemplateDinamis ? route('layanan.template-unduh.dinamis', $syarat) : null"
                                                        :unggah-url="route('berkas.unggah', array_filter([
                                                            'persyaratan' => $syarat->id,
                                                            'pengajuan' => $pengajuan?->id,
                                                        ]))"
                                                        :hapus-url="$berkasSyarat ? route('berkas.hapus', $berkasSyarat) : null"
                                                    />
                                                </div>
                                            </details>
                                        </div>
                                    @else
                                        <x-unggah-berkas 
                                            :persyaratan="$syarat"
                                            :berkas="$berkasSyarat"
                                            :dapat-diedit="true"
                                            :template-dinamis="$isTemplateDinamis"
                                            :template-lihat-url="$urlTemplateLihat"
                                            :template-url="$urlTemplateUnduh"
                                            :template-lihat-post-url="$isTemplateDinamis ? route('layanan.template-lihat.dinamis', $syarat) : null"
                                            :template-unduh-post-url="$isTemplateDinamis ? route('layanan.template-unduh.dinamis', $syarat) : null"
                                            :unggah-url="route('berkas.unggah', array_filter([
                                                'persyaratan' => $syarat->id,
                                                'pengajuan' => $pengajuan?->id,
                                            ]))"
                                            :hapus-url="$berkasSyarat ? route('berkas.hapus', $berkasSyarat) : null"
                                        />
                                    @endif
                                    @endif
                                    <x-galat-kolom :nama="$kunciBerkas" />
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-[#C9C5BE]/60">
                            @if($yudisiumBerkasSaja)
                                <a
                                    href="{{ route('dasbor.mahasiswa.yudisium') }}"
                                    class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                                >
                                    &larr; Kembali ke Pendaftaran Yudisium
                                </a>
                            @else
                                <button 
                                    type="button" 
                                    @click="langkahAktif = 1"
                                    class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                                >
                                    &larr; Kembali ke Form
                                </button>
                            @endif

                            <button 
                                type="button" 
                                @click="lanjut(yudisiumBerkasSaja ? 1 : 2)"
                                class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609]"
                            >
                                Periksa Ringkasan &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- ================= LANGKAH TERAKHIR: PRATINJAU & KONFIRMASI ================= -->
            <div x-show="yudisiumBerkasSaja ? langkahAktif === 2 : ((hasPersyaratan && langkahAktif === 3) || (!hasPersyaratan && langkahAktif === 2))" x-cloak class="space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-6">
                    <div class="border-b border-[#C9C5BE]/60 pb-3">
                        <h2 class="text-base font-bold text-[#191919]">
                            {{ $butuhAlurTtdLuar ? 'Kirim Permohonan untuk Verifikasi & Persetujuan Dekan' : 'Konfirmasi & Pernyataan Kebenaran Data' }}
                        </h2>
                        <p class="text-xs text-neutral-500">
                            @if($butuhAlurTtdLuar)
                                {{ $konfigTtdLuar['deskripsi_konfirmasi_awal'] ?? 'Periksa kembali isian Anda lalu kirim permohonan awal. QR tanda tangan Pemohon dibuat otomatis; setelah disahkan Fakultas, lembar cetak ber-TTD Dekan akan tersedia di halaman detail pengajuan.' }}
                            @else
                                Periksa kembali seluruh data sebelum diserahkan. Setelah diajukan secara resmi, Anda akan menerima Nomor Tiket Pelayanan FRS.
                            @endif
                        </p>
                    </div>

                    <!-- Kotak Pernyataan Integritas -->
                    <div class="p-4 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] text-xs space-y-2">
                        <div class="flex items-center gap-2 font-bold">
                            <svg class="w-4 h-4 text-[#945B00]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Pernyataan Pemohon</span>
                        </div>
                        <p class="text-neutral-700 leading-relaxed">
                            Dengan mengajukan permohonan ini, saya menyatakan bahwa seluruh data yang diisikan adalah benar dan sah. Apabila di kemudian hari ditemukan ketidaksesuaian data atau pemalsuan informasi, saya bersedia menerima sanksi akademik sesuai peraturan Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa.
                        </p>
                    </div>

                    @if($layanan->kerangka_pdf !== 'tanpa_dokumen' || $isLayananRemedial)
                        @php
                            $urlPratinjau = route($rutePrefix.'.ajukan.pratinjau', $layanan->slug);
                            $pratinjauGedung = $layanan->kode === '05_peminjaman_gedung';
                        @endphp
                        <div class="rounded-xl border border-slate-warm bg-carrara/40 p-4 space-y-3">
                            <div>
                                <h3 class="text-sm font-bold text-carbon">{{ $isLayananRemedial ? 'Pratinjau Formulir Pendaftaran Remedial' : 'Pratinjau surat' }}</h3>
                                <p class="text-xs text-carbon-body mt-1 leading-relaxed">
                                    @if($adalahYudisium)
                                        Pratinjau <strong>Surat Keterangan Lulus (draf)</strong> dari isian di layar ini. IPK dan tanggal yudisium diisi Admin Fakultas setelah verifikasi. Pratinjau bertanda draf, belum ditandatangani, dan tidak menyimpan permohonan.
                                    @elseif($isLayananRemedial)
                                        Buka pratinjau otomatis <strong>Formulir Pendaftaran Remedial</strong> dari isian di layar ini. Tanda tangan digital Mahasiswa akan terbit otomatis saat pengajuan dikirim.
                                    @else
                                        Buka draf surat dari isian di layar ini. Pratinjau bertanda draf, belum ditandatangani, dan tidak menyimpan permohonan.
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2">
                                @if($pratinjauGedung)
                                    <button
                                        type="submit"
                                        formtarget="_blank"
                                        formaction="{{ $urlPratinjau }}"
                                        name="jenis_pratinjau"
                                        value="permohonan"
                                        data-pratinjau="true"
                                        x-show="nilai.mode_layanan_gedung !== @js($modeGedungIzinSaja)"
                                        x-cloak
                                        class="px-4 py-2.5 rounded-xl border border-slate-warm bg-surface text-carbon text-xs font-semibold hover:bg-carrara"
                                    >
                                        Pratinjau Surat Permohonan
                                    </button>
                                    <button
                                        type="submit"
                                        formtarget="_blank"
                                        formaction="{{ $urlPratinjau }}"
                                        name="jenis_pratinjau"
                                        value="izin"
                                        data-pratinjau="true"
                                        x-show="nilai.mode_layanan_gedung !== @js($modeGedungSaja)"
                                        x-cloak
                                        class="px-4 py-2.5 rounded-xl border border-slate-warm bg-surface text-carbon text-xs font-semibold hover:bg-carrara"
                                    >
                                        Pratinjau Surat Izin Kegiatan
                                    </button>
                                @else
                                    <button
                                        type="submit"
                                        formtarget="_blank"
                                        formaction="{{ $urlPratinjau }}"
                                        name="jenis_pratinjau"
                                        value="utama"
                                        data-pratinjau="true"
                                        class="px-4 py-2.5 rounded-xl border border-slate-warm bg-surface text-carbon text-xs font-semibold hover:bg-carrara"
                                    >
                                        {{ $isLayananRemedial ? 'Pratinjau Formulir Remedial' : 'Pratinjau Surat' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Final Submit -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[#C9C5BE]/60">
                        <button 
                            type="button" 
                            @click="langkahAktif = yudisiumBerkasSaja ? 1 : (hasPersyaratan ? 2 : 1)"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                        >
                            &larr; {{ $yudisiumBerkasSaja ? 'Periksa Kembali Berkas' : 'Periksa Kembali Isian' }}
                        </button>

                        <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                            <button 
                                type="submit" 
                                data-draf="true"
                                formaction="{{ $urlDraf }}"
                                @disabled($kuotaCutiHabis)
                                class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] {{ $kuotaCutiHabis ? 'opacity-50 cursor-not-allowed' : '' }}"
                            >
                                {{ $isModeRevisi ? 'Simpan Perubahan Sementara' : 'Simpan Draf' }}
                            </button>

                            @php
                                $ajukanYudisiumTerkunci = $adalahYudisium && ! $yudisiumSiapFakultas;
                            @endphp
                            <button 
                                type="submit" 
                                @disabled($kuotaCutiHabis || $ajukanYudisiumTerkunci)
                                title="{{ $ajukanYudisiumTerkunci ? 'Selesaikan Surat Persetujuan Yudisium PA di menu Pendaftaran Yudisium dulu.' : '' }}"
                                class="px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all shadow-md flex items-center gap-2 {{ ($kuotaCutiHabis || $ajukanYudisiumTerkunci) ? 'opacity-50 cursor-not-allowed' : '' }}"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $isModeRevisi ? 'Kirim Ulang Pengajuan' : ($adalahYudisium ? 'Ajukan ke Fakultas' : 'Ajukan Permohonan Resmi') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            /**
             * Validasi formulir pengajuan layanan: galat tampil di bawah tiap isian (mirip formulir registrasi),
             * langkah berikutnya diblokir selama masih ada isian yang salah, dan galat dari server
             * ditampilkan pada isian yang bersangkutan.
             */
            function formPengajuan(konfigurasi) {
                return {
                    langkahAktif: konfigurasi.langkahAwal,
                    totalLangkah: konfigurasi.totalLangkah,
                    hasPersyaratan: konfigurasi.hasPersyaratan,
                    yudisiumBerkasSaja: Boolean(konfigurasi.yudisiumBerkasSaja),
                    aturan: konfigurasi.aturan,
                    nilai: konfigurasi.nilai,
                    berkasTerisi: konfigurasi.berkasTerisi,
                    galatServer: konfigurasi.galatServer,
                    anggotaList: konfigurasi.anggotaList,
                    rincianMkList: konfigurasi.rincianMkList || [{ nama: '', kode: '', sks: '' }],
                    batasAnggota: konfigurasi.batasAnggota,
                    isLayananCuti: Boolean(konfigurasi.isLayananCuti),
                    isLayananRemedial: Boolean(konfigurasi.isLayananRemedial),
                    tarifRemedialPerSks: Number(konfigurasi.tarifRemedialPerSks ?? 75000),
                    tahunAkademikAwal: konfigurasi.tahunAkademikAwal ?? '',
                    pengajuanId: konfigurasi.pengajuanId ?? null,
                    sentuh: {},
                    sudahCoba: { 1: false, 2: false },

                    init() {
                        if (this.aturan.jumlah_anggota) {
                            this.nilai.jumlah_anggota = String(this.anggotaList.length);
                        }
                        if (this.isLayananRemedial) {
                            this.sinkronTotalSksRemedial();
                        }
                        this.$nextTick(() => this.sinkronEksklusifDosen());
                        if (Object.keys(this.galatServer).length > 0) {
                            this.$nextTick(() => setTimeout(() => this.gulirKeGalatPertama(), 150));
                        }
                    },

                    kosong(nilai) {
                        return nilai === null || nilai === undefined || String(nilai).trim() === '';
                    },

                    kolomAktif(nama, dikunjungi = []) {
                        const aturan = this.aturan[nama];
                        if (!aturan || !aturan.kondisi) {
                            return true;
                        }
                        if (dikunjungi.includes(nama)) {
                            return true;
                        }
                        const kolomInduk = aturan.kondisi.kolom;
                        if (kolomInduk && !this.kolomAktif(kolomInduk, dikunjungi.concat([nama]))) {
                            return false;
                        }
                        const aktual = String(this.nilai[kolomInduk] ?? '');
                        const target = String(aturan.kondisi.nilai ?? '');
                        switch (aturan.kondisi.operator) {
                            case '!=':
                            case '<>':
                                return aktual !== target;
                            case 'in':
                                return target.split(',').map((item) => item.trim()).includes(aktual);
                            default:
                                return aktual === target;
                        }
                    },

                    langkahDari(nama) {
                        if (this.aturan[nama] && this.aturan[nama].tipe === 'berkas') {
                            return this.yudisiumBerkasSaja ? 1 : 2;
                        }

                        return 1;
                    },

                    namaPadaLangkah(langkah) {
                        return Object.keys(this.aturan).filter((nama) => this.langkahDari(nama) === langkah);
                    },

                    galat(nama) {
                        const sudahDisentuh = this.sentuh[nama] || this.sudahCoba[this.langkahDari(nama)];
                        if (sudahDisentuh) {
                            return this.galatKlien(nama) || this.galatServer[nama] || '';
                        }
                        return this.galatServer[nama] || '';
                    },

                    galatKlien(nama) {
                        const aturan = this.aturan[nama];
                        if (!aturan || !this.kolomAktif(nama)) {
                            return '';
                        }

                        switch (aturan.tipe) {
                            case 'anggota_kelompok':
                                return this.galatAnggota(aturan);
                            case 'rentang_tanggal':
                                return this.galatRentang(nama, aturan);
                            case 'berkas':
                                // Pengecualian surat cuti sebelumnya ditentukan server, sehingga tidak dicek di klien.
                                if (nama === 'berkas_aktif_surat_cuti') {
                                    return '';
                                }
                                return aturan.wajib && !this.berkasTerisi[nama]
                                    ? `Persyaratan berkas '${aturan.label}' wajib diunggah.`
                                    : '';
                            case 'otomatis_dari_akun':
                                return aturan.wajib && this.kosong(this.nilai[nama])
                                    ? `${aturan.label} belum terisi pada profil akun Anda. Lengkapi profil Anda terlebih dahulu.`
                                    : '';
                        }

                        if (this.isLayananRemedial && nama === 'mata_kuliah') {
                            return this.galatRincianMk();
                        }

                        const nilai = this.nilai[nama];
                        if (this.kosong(nilai)) {
                            return aturan.wajib ? `${aturan.label} wajib diisi.` : '';
                        }

                        if (nama === 'jumlah_anggota') {
                            const pesanJumlah = this.galatJumlahAnggota(String(nilai).trim());
                            if (pesanJumlah) {
                                return pesanJumlah;
                            }
                        }

                        const pesanAturan = this.galatAturan(aturan, String(nilai).trim(), nama);
                        if (pesanAturan) {
                            return pesanAturan;
                        }

                        if (nama === 'jumlah_anggota' && Number(nilai) !== this.anggotaList.length) {
                            return `Jumlah anggota tim harus sama dengan jumlah anggota yang didaftarkan (${this.anggotaList.length} orang).`;
                        }

                        if (nama === 'waktu_mulai' || nama === 'waktu_selesai') {
                            const menit = this.menitDariJam(nilai);
                            if (menit === null) {
                                return `${aturan.label} harus berformat 24 jam (HH.MM), contoh 08.30.`;
                            }

                            const menitMulai = this.menitDariJam(this.nilai.waktu_mulai);
                            const tanggalSama = !this.kosong(this.nilai.tanggal_mulai)
                                && String(this.nilai.tanggal_mulai) === String(this.nilai.tanggal_selesai);
                            if (nama === 'waktu_selesai' && tanggalSama && menitMulai !== null && menit <= menitMulai) {
                                return 'Jam selesai harus lebih akhir dari jam mulai pada hari yang sama.';
                            }
                        }

                        if (nama === 'tanggal_selesai' && this.aturan.tanggal_mulai && !this.kosong(this.nilai.tanggal_mulai)
                            && String(nilai).trim() < String(this.nilai.tanggal_mulai).trim()) {
                            return 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                        }

                        return '';
                    },

                    galatJumlahAnggota(teks) {
                        const { min, max } = this.batasAnggota;

                        if (!/^[+-]?\d+$/.test(teks)) {
                            return 'Jumlah anggota tim harus berupa bilangan bulat.';
                        }

                        const jumlah = Number(teks);
                        if (jumlah < min) {
                            return `Jumlah anggota tim minimal ${min} orang.`;
                        }
                        if (jumlah > max) {
                            return `Jumlah anggota tim maksimal ${max} orang.`;
                        }

                        return '';
                    },

                    galatAturan(aturan, teks, nama = '') {
                        if (nama === 'ipk' && aturan.numerik) {
                            if (!/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/.test(teks)) {
                                return `${aturan.label} hanya boleh berisi angka dengan pemisah titik (.) maksimal 2 desimal tanpa nol di depan, contoh 3.75.`;
                            }
                            const minIpk = Number(aturan.min ?? 0);
                            const maxIpk = Number(aturan.max ?? 4);
                            const nilaiIpk = Number(teks);
                            if (nilaiIpk < minIpk || nilaiIpk > maxIpk) {
                                return `${aturan.label} harus bernilai antara ${minIpk.toFixed(2)} sampai ${maxIpk.toFixed(2)}.`;
                            }

                            return '';
                        }

                        if (['tahun_akademik_mulai', 'tahun_akademik_aktif', 'tahun_akademik_pindah'].includes(nama) && aturan.pola) {
                            const cocokTahun = /^(\d{4})\/(\d{4})$/.exec(teks);
                            if (!cocokTahun) {
                                return `${aturan.label} harus berupa angka tahun yang valid (contoh 2026/2027).`;
                            }
                            const tahunAwal = Number(cocokTahun[1]);
                            const tahunAkhir = Number(cocokTahun[2]);
                            if (tahunAwal < 2000 || tahunAwal > 2100 || tahunAkhir !== tahunAwal + 1) {
                                return `${aturan.label} harus berupa angka tahun yang valid (contoh 2026/2027).`;
                            }

                            return '';
                        }

                        if (aturan.numerik) {
                            if (isNaN(Number(teks))) {
                                return `${aturan.label} harus berupa angka.`;
                            }
                            if (aturan.bulat && !/^[+-]?\d+$/.test(teks)) {
                                return `${aturan.label} harus berupa bilangan bulat.`;
                            }
                            const angka = Number(teks);
                            if (aturan.min !== null && angka < aturan.min) {
                                return `${aturan.label} minimal ${aturan.min}.`;
                            }
                            if (aturan.max !== null && angka > aturan.max) {
                                return `${aturan.label} maksimal ${aturan.max}.`;
                            }
                        } else if (aturan.tanggal) {
                            if (!/^\d{4}-\d{2}-\d{2}$/.test(teks) || isNaN(Date.parse(teks))) {
                                return `${aturan.label} harus berupa tanggal yang valid.`;
                            }
                        } else {
                            const panjang = Array.from(teks).length;
                            if (aturan.min !== null && panjang < aturan.min) {
                                return `${aturan.label} minimal ${aturan.min} karakter.`;
                            }
                            if (aturan.max !== null && panjang > aturan.max) {
                                return `${aturan.label} maksimal ${aturan.max} karakter.`;
                            }
                        }

                        if (aturan.pilihan && !aturan.pilihan.includes(teks)) {
                            return `Pilihan pada ${aturan.label} tidak valid.`;
                        }

                        if (aturan.pola && !new RegExp(aturan.pola).test(teks)) {
                            return `${aturan.label} tidak sesuai format yang diharapkan.`;
                        }

                        if (aturan.digitMin !== null && aturan.digitMaks !== null) {
                            if (!/^\d+$/.test(teks)) {
                                return `${aturan.label} hanya boleh berisi angka.`;
                            }
                            const jumlahDigit = Array.from(teks).length;
                            if (jumlahDigit < aturan.digitMin || jumlahDigit > aturan.digitMaks) {
                                return `${aturan.label} harus berupa deretan angka sebanyak ${aturan.digitMin} sampai ${aturan.digitMaks} digit.`;
                            }
                        }

                        return '';
                    },

                    isTombolKontrol(event) {
                        return event.ctrlKey
                            || event.metaKey
                            || event.altKey
                            || ['Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key);
                    },

                    blokirNonAngkaBulat(event) {
                        if (!this.isTombolKontrol(event) && !/^\d$/.test(event.key)) {
                            event.preventDefault();
                        }
                    },

                    blokirAngkaNegatif(event, harusBulat = true) {
                        if (this.isTombolKontrol(event)) {
                            return;
                        }
                        if (['-', '+', 'e', 'E'].includes(event.key) || (harusBulat && (event.key === '.' || event.key === ','))) {
                            event.preventDefault();
                        }
                    },

                    blokirNonDesimalTitik(event) {
                        if (this.isTombolKontrol(event)) {
                            return;
                        }
                        if (!/^[0-9.]$/.test(event.key)) {
                            event.preventDefault();

                            return;
                        }
                        const nilaiSaatIni = String(event.target?.value ?? '');
                        const teksTerpilih = event.target && typeof event.target.selectionStart === 'number'
                            ? nilaiSaatIni.slice(event.target.selectionStart, event.target.selectionEnd)
                            : '';
                        if (event.key === '.' && nilaiSaatIni.includes('.') && !teksTerpilih.includes('.')) {
                            event.preventDefault();
                        }
                    },

                    adaGalatIpkTerisi() {
                        const aturanIpk = this.aturan.ipk;
                        if (!aturanIpk || !aturanIpk.numerik || !this.kolomAktif('ipk')) {
                            return false;
                        }
                        if (this.kosong(this.nilai.ipk)) {
                            return false;
                        }

                        return this.galatAturan(aturanIpk, String(this.nilai.ipk).trim(), 'ipk') !== '';
                    },

                    perbaruiTahunAkademik(namaKolom, raw) {
                        const bersih = String(raw ?? '').replace(/\D/g, '').slice(0, 4);
                        this.tahunAkademikAwal = bersih;
                        if (/^\d{4}$/.test(bersih)) {
                            const tahunAwal = Number(bersih);
                            this.nilai[namaKolom] = `${tahunAwal}/${tahunAwal + 1}`;
                        } else {
                            this.nilai[namaKolom] = bersih;
                        }
                        this.ubahField(namaKolom);
                    },

                    galatRentang(nama, aturan) {
                        const mulai = this.nilai[nama + '_mulai'];
                        const selesai = this.nilai[nama + '_selesai'];

                        if (aturan.wajib && (this.kosong(mulai) || this.kosong(selesai))) {
                            return `Tanggal mulai dan selesai untuk '${aturan.label}' wajib diisi.`;
                        }
                        if (!this.kosong(mulai) && !this.kosong(selesai) && String(selesai) < String(mulai)) {
                            return 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                        }

                        return '';
                    },

                    galatAnggota(aturan) {
                        const { min, max } = this.batasAnggota;
                        const daftar = this.anggotaList;

                        if (aturan.wajib && (daftar.length < min || daftar.length > max)) {
                            return `Jumlah anggota kelompok harus antara ${min} sampai ${max} orang.`;
                        }

                        const sudahAda = [];
                        for (let i = 0; i < daftar.length; i++) {
                            const baris = i + 1;
                            const nim = String(daftar[i].nim ?? '').trim();

                            if (this.kosong(daftar[i].nama)) {
                                return `Nama anggota pada baris ${baris} wajib diisi.`;
                            }
                            if (!/^\d{1,20}$/.test(nim)) {
                                return `NIM anggota pada baris ${baris} harus berupa deretan angka maksimal 20 digit.`;
                            }
                            if (sudahAda.includes(nim)) {
                                return `Terdapat NIM ganda (${nim}) dalam daftar anggota kelompok.`;
                            }
                            sudahAda.push(nim);
                        }

                        return '';
                    },

                    sentuhField(nama) {
                        this.sentuh[nama] = true;
                    },

                    ubahField(nama) {
                        if (this.galatServer[nama]) {
                            delete this.galatServer[nama];
                            this.sentuh[nama] = true;
                        }
                    },

                    slotDosenEksklusif() {
                        return [
                            'pembimbing_1_id', 'pembimbing_2_id', 'pembimbing_nama',
                            'penguji_1_nama', 'penguji_2_nama', 'penguji_1_id', 'penguji_2_id',
                            'kaprodi_id', 'sekprodi_id',
                        ];
                    },

                    _sinkronDosenRaf: null,

                    jadwalkanSinkronEksklusifDosen() {
                        if (this._sinkronDosenRaf !== null) {
                            return;
                        }
                        this._sinkronDosenRaf = requestAnimationFrame(() => {
                            this._sinkronDosenRaf = null;
                            this.sinkronEksklusifDosen();
                        });
                    },

                    sinkronEksklusifDosen() {
                        const slot = this.slotDosenEksklusif();
                        const terpakai = {};
                        const nilaiTerpakai = new Set();

                        slot.forEach((nama) => {
                            const select = this.$root.querySelector(`[data-dosen-slot="${nama}"] select`);
                            let nilai = String(this.nilai[nama] ?? '').trim();
                            if (select) {
                                nilai = String(select.value ?? '').trim();
                            }

                            if (nilai === '') {
                                this.nilai[nama] = '';
                                return;
                            }

                            if (nilaiTerpakai.has(nilai)) {
                                this.nilai[nama] = '';
                                if (select) {
                                    select.value = '';
                                }
                                return;
                            }

                            this.nilai[nama] = nilai;
                            terpakai[nama] = nilai;
                            nilaiTerpakai.add(nilai);
                        });

                        this.$root.querySelectorAll('[data-dosen-slot] select').forEach((select) => {
                            const namaSlot = select.closest('[data-dosen-slot]')?.getAttribute('data-dosen-slot');
                            if (!namaSlot || !slot.includes(namaSlot)) {
                                return;
                            }

                            const nilaiSaya = String(terpakai[namaSlot] ?? '');
                            Array.from(select.options).forEach((opt) => {
                                if (!opt.value) {
                                    opt.disabled = false;
                                    return;
                                }
                                const id = String(opt.value);
                                opt.disabled = nilaiTerpakai.has(id) && id !== nilaiSaya;
                            });
                        });
                    },

                    berkasBerubah(detail) {
                        const nama = 'berkas_' + detail.slot;
                        this.berkasTerisi[nama] = detail.terisi;
                        this.sentuh[nama] = true;
                        delete this.galatServer[nama];
                    },

                    perbaruiPengajuan(detail) {
                        if (!detail) {
                            return;
                        }
                        if (detail.pengajuan_id) {
                            this.pengajuanId = detail.pengajuan_id;
                        }
                        if (!detail.kirim_url) {
                            return;
                        }
                        const form = document.getElementById('form-pengajuan');
                        if (!form) {
                            return;
                        }
                        form.action = detail.kirim_url;
                        form.querySelectorAll('[data-draf="true"]').forEach((tombol) => {
                            if (detail.draf_url) {
                                tombol.setAttribute('formaction', detail.draf_url);
                            }
                        });
                        if (detail.edit_url && window.location.pathname !== new URL(detail.edit_url, window.location.origin).pathname) {
                            window.history.replaceState({}, '', detail.edit_url);
                        }
                    },

                    tambahAnggota(nama) {
                        if (this.anggotaList.length < this.batasAnggota.max) {
                            this.anggotaList.push({ nama: '', nim: '', kontak: '', is_ketua: false });
                            this.ubahField(nama);
                            this.sinkronJumlahKeDaftar();
                        }
                    },

                    hapusAnggota(indeks, nama) {
                        if (this.anggotaList.length > this.batasAnggota.min && indeks > 0) {
                            this.anggotaList.splice(indeks, 1);
                            this.ubahField(nama);
                            this.sinkronJumlahKeDaftar();
                        }
                    },

                    parseSksRemedial(nilai) {
                        const teks = String(nilai ?? '').trim();
                        if (!/^\d+$/.test(teks)) {
                            return null;
                        }
                        const angka = Number(teks);
                        if (!Number.isInteger(angka) || angka < 1 || angka > 3) {
                            return null;
                        }

                        return angka;
                    },

                    hitungTotalSksRemedial() {
                        const daftar = Array.isArray(this.rincianMkList) ? this.rincianMkList : [];

                        return daftar.reduce((acc, mk) => {
                            const sks = this.parseSksRemedial(mk?.sks);

                            return acc + (sks ?? 0);
                        }, 0);
                    },

                    sinkronTotalSksRemedial() {
                        this.nilai.mata_kuliah = JSON.stringify(this.rincianMkList);
                        if (this.nilai.total_sks !== undefined) {
                            this.nilai.total_sks = String(this.hitungTotalSksRemedial());
                        }
                    },

                    sksBarisTidakSah(mk, nama) {
                        const sksRaw = String(mk?.sks ?? '').trim();
                        if (sksRaw !== '' && this.parseSksRemedial(sksRaw) === null) {
                            return true;
                        }

                        return Boolean(this.galat(nama)) && this.parseSksRemedial(sksRaw) === null;
                    },

                    formatRupiahRemedial() {
                        const total = this.hitungTotalSksRemedial() * this.tarifRemedialPerSks;
                        return 'Rp ' + Number(total || 0).toLocaleString('id-ID');
                    },

                    galatRincianMk() {
                        const daftar = Array.isArray(this.rincianMkList) ? this.rincianMkList : [];
                        if (daftar.length === 0) {
                            return 'Minimal satu mata kuliah remedial wajib diisi.';
                        }
                        if (daftar.length > 4) {
                            return 'Pendaftaran ujian remedial maksimal 4 mata kuliah.';
                        }

                        let jumlahTerisi = 0;
                        for (let i = 0; i < daftar.length; i++) {
                            const baris = i + 1;
                            const namaMk = String(daftar[i]?.nama ?? '').trim();
                            const kodeMk = String(daftar[i]?.kode ?? '').trim();
                            const sksRaw = String(daftar[i]?.sks ?? '').trim();

                            if (namaMk === '' && kodeMk === '' && sksRaw === '') {
                                if (daftar.length > 1) {
                                    return `Baris ${baris} masih kosong. Lengkapi atau hapus baris tersebut.`;
                                }

                                continue;
                            }

                            jumlahTerisi++;
                            if (kodeMk === '') {
                                return `Kode mata kuliah pada baris ${baris} wajib diisi.`;
                            }
                            if (sksRaw !== '' && this.parseSksRemedial(sksRaw) === null) {
                                return `SKS pada baris ${baris} hanya bisa diambil di rentang 1-3.`;
                            }
                            if (namaMk === '') {
                                return `Nama mata kuliah pada baris ${baris} wajib diisi.`;
                            }
                            if (sksRaw === '') {
                                return `SKS pada baris ${baris} wajib diisi (rentang 1-3).`;
                            }
                        }

                        if (jumlahTerisi === 0) {
                            return 'Minimal satu mata kuliah remedial wajib diisi.';
                        }

                        return '';
                    },

                    tambahRincianMk(nama) {
                        if (this.rincianMkList.length >= 4) {
                            return;
                        }
                        this.rincianMkList.push({ nama: '', kode: '', sks: '' });
                        this.sinkronRincianMk(nama, false);
                    },

                    hapusRincianMk(indeks, nama) {
                        if (this.rincianMkList.length > 1) {
                            this.rincianMkList.splice(indeks, 1);
                            this.sinkronRincianMk(nama, false);
                        }
                    },

                    sinkronRincianMk(nama, tandaiSentuh = false) {
                        this.sinkronTotalSksRemedial();
                        this.ubahField(nama);
                        this.ubahField('total_sks');
                        if (tandaiSentuh) {
                            this.sentuhField(nama);
                        }
                    },

                    ubahSksRincianMk(indeks, nama) {
                        this.sinkronTotalSksRemedial();
                        this.ubahField(nama);
                        this.ubahField('total_sks');

                        const sksRaw = String(this.rincianMkList[indeks]?.sks ?? '').trim();
                        if (sksRaw !== '' && this.parseSksRemedial(sksRaw) === null) {
                            this.sentuhField(nama);
                        }
                        if (Number(this.nilai.total_sks) > 9) {
                            this.sentuhField('total_sks');
                        }
                    },

                    menitDariJam(jam) {
                        const cocok = /^([01]?\d|2[0-3])[.:]([0-5]\d)$/.exec(String(jam ?? '').trim());
                        return cocok ? Number(cocok[1]) * 60 + Number(cocok[2]) : null;
                    },

                    bagianJam(nilai, bagian) {
                        const cocok = /^([01]?\d|2[0-3])[.:]([0-5]\d)$/.exec(String(nilai ?? '').trim());
                        if (!cocok) {
                            return '';
                        }
                        return bagian === 'jam' ? cocok[1].padStart(2, '0') : cocok[2];
                    },

                    sinkronMinTanggalSelesai() {
                        const inputSelesai = document.querySelector('[data-datetime-field="tanggal_selesai"]');
                        if (!inputSelesai || !inputSelesai._flatpickr) {
                            return;
                        }
                        const tglMulai = String(this.nilai.tanggal_mulai ?? '').trim();
                        if (/^\d{4}-\d{2}-\d{2}$/.test(tglMulai)) {
                            const [tahun, bulan, hari] = tglMulai.split('-').map(Number);
                            inputSelesai._flatpickr.set('minDate', new Date(tahun, bulan - 1, hari, 0, 0));
                        } else {
                            inputSelesai._flatpickr.set('minDate', null);
                        }
                    },

                    aturTanggalJam(namaTanggal, namaJam, val) {
                        const cocok = /^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/.exec(String(val ?? '').trim());
                        if (!cocok) {
                            this.nilai[namaTanggal] = '';
                            this.nilai[namaJam] = '';
                        } else {
                            this.nilai[namaTanggal] = `${cocok[3]}-${cocok[2]}-${cocok[1]}`;
                            this.nilai[namaJam] = `${cocok[4]}.${cocok[5]}`;
                        }
                        this.ubahField(namaTanggal);
                        this.ubahField(namaJam);

                        if (namaTanggal === 'tanggal_mulai') {
                            this.sinkronMinTanggalSelesai();
                            if (!this.kosong(this.nilai.tanggal_selesai)) {
                                this.sentuhField('tanggal_selesai');
                                this.ubahField('tanggal_selesai');
                            }
                            if (!this.kosong(this.nilai.waktu_selesai)) {
                                this.sentuhField('waktu_selesai');
                                this.ubahField('waktu_selesai');
                            }
                        }
                    },

                    sinkronJumlahKeDaftar() {
                        if (this.aturan.jumlah_anggota) {
                            this.nilai.jumlah_anggota = String(this.anggotaList.length);
                            this.ubahField('jumlah_anggota');
                        }
                    },

                    sinkronDariJumlah(nama) {
                        if (nama !== 'jumlah_anggota') {
                            return;
                        }

                        this.sentuhField(nama);

                        const target = Number(this.nilai.jumlah_anggota);
                        const { min, max } = this.batasAnggota;
                        if (this.kosong(this.nilai.jumlah_anggota) || !Number.isInteger(target) || target < min || target > max) {
                            return;
                        }

                        while (this.anggotaList.length < target) {
                            this.anggotaList.push({ nama: '', nim: '', kontak: '', is_ketua: false });
                        }
                        while (this.anggotaList.length > target) {
                            this.anggotaList.pop();
                        }
                        this.ubahField('anggota_kelompok');
                    },

                    langkahBerisiGalat(langkah) {
                        return this.namaPadaLangkah(langkah).some((nama) => this.galatKlien(nama) !== '');
                    },

                    lanjut(dari) {
                        this.sudahCoba[dari] = true;
                        if (this.langkahBerisiGalat(dari)) {
                            this.$nextTick(() => this.gulirKeGalatPertama());
                            return;
                        }
                        this.langkahAktif = dari + 1;
                        this.$nextTick(() => this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    },

                    catatTombolSubmit(event) {
                        const tombol = event.target.closest('button[type="submit"], input[type="submit"]');
                        if (tombol) {
                            this._tombolSubmitTerakhir = tombol;
                        }
                    },

                    adalahAksiRingan(event) {
                        const kandidat = [event.submitter, document.activeElement, this._tombolSubmitTerakhir]
                            .filter((el) => el instanceof HTMLElement);

                        for (const el of kandidat) {
                            if (el.dataset?.draf === 'true' || el.dataset?.pratinjau === 'true') {
                                return true;
                            }
                            const formaction = el.getAttribute?.('formaction') || '';
                            if (formaction.includes('/pratinjau') || formaction.includes('simpan-draf') || formaction.includes('/draf')) {
                                return true;
                            }
                        }

                        return false;
                    },

                    adalahPratinjau(event) {
                        const kandidat = [event.submitter, document.activeElement, this._tombolSubmitTerakhir]
                            .filter((el) => el instanceof HTMLElement);

                        return kandidat.some((el) => {
                            if (el.dataset?.pratinjau === 'true') {
                                return true;
                            }

                            return (el.getAttribute?.('formaction') || '').includes('/pratinjau');
                        });
                    },

                    validasiSubmit(event) {
                        if (this.isLayananRemedial) {
                            this.sinkronTotalSksRemedial();
                        }

                        // Pratinjau tidak boleh jadi navigasi POST: penampil PDF Chrome
                        // memuat ulang URL itu lewat GET dan menampilkan "Failed to load PDF document".
                        if (this.adalahPratinjau(event)) {
                            event.preventDefault();
                            if (this.adaGalatIpkTerisi()) {
                                this.sentuh.ipk = true;
                                this.langkahAktif = 1;
                                this.$nextTick(() => this.gulirKeGalatPertama());

                                return;
                            }
                            this.bukaPratinjau(event);

                            return;
                        }

                        // Draf boleh dikirim dengan isian belum lengkap;
                        // validasi ketat hanya untuk pengajuan resmi (kecuali format/rentang IPK bila sudah diisi).
                        // Fallback: event.submitter bisa null (Enter / quirk browser).
                        if (this.adalahAksiRingan(event)) {
                            if (this.adaGalatIpkTerisi()) {
                                event.preventDefault();
                                this.sentuh.ipk = true;
                                this.langkahAktif = 1;
                                this.$nextTick(() => this.gulirKeGalatPertama());
                            }

                            return;
                        }

                        this.sudahCoba[1] = true;
                        this.sudahCoba[2] = true;

                        const langkahBermasalah = [1, 2].find((langkah) => this.langkahBerisiGalat(langkah));
                        if (langkahBermasalah) {
                            event.preventDefault();
                            this.langkahAktif = langkahBermasalah;
                            this.$nextTick(() => this.gulirKeGalatPertama());
                        }
                    },

                    bukaPratinjau(event) {
                        const tombol = [event.submitter, this._tombolSubmitTerakhir, document.activeElement]
                            .find((el) => el instanceof HTMLElement && (el.dataset?.pratinjau === 'true' || (el.getAttribute?.('formaction') || '').includes('/pratinjau')));
                        const tujuan = tombol?.getAttribute?.('formaction') || '';
                        const tab = window.open('', '_blank');

                        if (!tab) {
                            window.alert('Izinkan pop-up untuk membuka pratinjau surat.');

                            return;
                        }

                        tab.document.title = 'Menyiapkan pratinjau…';
                        const data = new FormData(event.target);
                        data.set('jenis_pratinjau', tombol?.value || 'utama');
                        for (const [kunci, nilai] of [...data.entries()]) {
                            if (nilai instanceof File) {
                                data.delete(kunci);
                            }
                        }

                        fetch(tujuan, {
                            method: 'POST',
                            body: data,
                            credentials: 'same-origin',
                            headers: { 'Accept': 'application/pdf, text/plain' },
                        }).then(async (resp) => {
                            const tipe = resp.headers.get('content-type') || '';
                            if (!resp.ok || !tipe.includes('application/pdf')) {
                                const pesan = await resp.text();
                                tab.document.body.textContent = pesan || 'Pratinjau PDF gagal dibuka.';

                                return;
                            }

                            tab.location = resp.url;
                        }).catch(() => {
                            tab.document.body.textContent = 'Pratinjau PDF gagal dibuka. Periksa koneksi lalu coba lagi.';
                        });
                    },

                    bukaTemplateDinamis(detail) {
                        if (!detail || !detail.url) {
                            return;
                        }

                        const form = document.getElementById('form-pengajuan');
                        if (!form) {
                            return;
                        }

                        const data = new FormData(form);
                        for (const [kunci, isi] of [...data.entries()]) {
                            if (isi instanceof File) {
                                data.delete(kunci);
                            }
                        }
                        for (const [kunci, isi] of Object.entries(this.nilai || {})) {
                            if (isi === null || isi === undefined) {
                                data.set(kunci, '');
                            } else if (typeof isi === 'string' || typeof isi === 'number' || typeof isi === 'boolean') {
                                data.set(kunci, String(isi));
                            }
                        }
                        if (this.pengajuanId) {
                            data.set('pengajuan', String(this.pengajuanId));
                        }

                        const headers = { 'Accept': 'application/pdf, text/plain' };
                        const csrfToken = data.get('_token');
                        if (typeof csrfToken === 'string' && csrfToken !== '') {
                            headers['X-CSRF-TOKEN'] = csrfToken;
                        }

                        if (detail.mode === 'lihat') {
                            const tab = window.open('', '_blank');
                            if (!tab) {
                                window.alert('Izinkan pop-up untuk melihat pratinjau formulir.');

                                return;
                            }

                            tab.document.title = 'Menyiapkan formulir…';
                            fetch(detail.url, {
                                method: 'POST',
                                body: data,
                                credentials: 'same-origin',
                                headers,
                            }).then(async (resp) => {
                                const tipe = resp.headers.get('content-type') || '';
                                if (!resp.ok || !tipe.includes('application/pdf')) {
                                    const pesan = await resp.text();
                                    tab.document.body.textContent = pesan || 'Formulir PDF gagal dibuka.';

                                    return;
                                }

                                tab.location = resp.url;
                            }).catch(() => {
                                tab.document.body.textContent = 'Formulir PDF gagal dibuka. Periksa koneksi lalu coba lagi.';
                            });

                            return;
                        }

                        fetch(detail.url, {
                            method: 'POST',
                            body: data,
                            credentials: 'same-origin',
                            headers,
                        }).then(async (resp) => {
                            const tipe = resp.headers.get('content-type') || '';
                            if (!resp.ok || !tipe.includes('application/pdf')) {
                                const pesan = await resp.text();
                                window.alert(pesan || 'Formulir PDF gagal diunduh.');

                                return;
                            }

                            const disposisi = resp.headers.get('content-disposition') || '';
                            const cocokNama = /filename="([^"]+)"/i.exec(disposisi);
                            const namaBerkas = cocokNama ? cocokNama[1] : 'Formulir_Aktif_Kuliah_Kembali.pdf';
                            const blob = await resp.blob();
                            const blobUrl = URL.createObjectURL(blob);
                            const tautan = document.createElement('a');
                            tautan.href = blobUrl;
                            tautan.download = namaBerkas;
                            document.body.appendChild(tautan);
                            tautan.click();
                            tautan.remove();
                            setTimeout(() => URL.revokeObjectURL(blobUrl), 1000);
                        }).catch(() => {
                            window.alert('Formulir PDF gagal diunduh. Periksa koneksi lalu coba lagi.');
                        });
                    },

                    gulirKeGalatPertama() {
                        const semua = this.$root.querySelectorAll('[data-field-error="true"]');
                        const pertama = Array.from(semua).find((elemen) => elemen.offsetParent !== null);
                        if (pertama) {
                            pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            const kontrol = pertama.querySelector('input:not([readonly]):not([type="hidden"]):not([type="file"]), select, textarea');
                            if (kontrol) {
                                kontrol.focus({ preventScroll: true });
                            }
                        }
                    },
                };
            }
        </script>
    @endpush
</x-layouts.app>
