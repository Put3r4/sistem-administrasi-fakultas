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
        $profil = $user->profilMahasiswa ?? $user->profilDosen;
        $draftData = $pengajuan?->snapshot_data['data_form'] ?? [];
        $hasPersyaratan = $layanan->persyaratan->count() > 0;
        $persyaratanPemohon = $layanan->persyaratan->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin);

        $langkahItems = [
            ['nomor' => 1, 'judul' => 'Isian Formulir', 'deskripsi' => 'Biodata & Keperluan'],
        ];
        if ($hasPersyaratan) {
            $langkahItems[] = ['nomor' => 2, 'judul' => 'Unggah Berkas', 'deskripsi' => 'Persyaratan Dokumen'];
            $langkahItems[] = ['nomor' => 3, 'judul' => 'Konfirmasi', 'deskripsi' => 'Periksa & Ajukan'];
        } else {
            $langkahItems[] = ['nomor' => 2, 'judul' => 'Konfirmasi', 'deskripsi' => 'Periksa & Ajukan'];
        }

        $nilaiOtomatis = fn ($kolom) => match ($kolom->nama_kolom) {
            'nama' => $user->profilDosen ? ($user->name . ($user->profilDosen->gelar ? ', ' . $user->profilDosen->gelar : '')) : $user->name,
            'nim' => $user->profilMahasiswa?->nim ?? $user->profilDosen?->nidn ?? '',
            'nidn' => $user->profilDosen?->nidn ?? '',
            'prodi' => $profil?->prodi?->nama ?? '',
            'semester' => (string) ($user->profilMahasiswa?->semester_berjalan ?? 1),
            'tahun_akademik' => app(\App\Services\NormalisasiService::class)->formatTahunAkademik(),
            'tempat_lahir' => $user->profilMahasiswa?->tempat_lahir ?? '',
            'tanggal_lahir' => $user->profilMahasiswa?->tanggal_lahir?->format('d/m/Y') ?? '',
            'no_hp', 'kontak', 'no_wa' => $user->profilMahasiswa?->no_hp ?? $user->profilMahasiswa?->no_wa ?? $user->profilDosen?->no_wa ?? '',
            default => old($kolom->nama_kolom, $draftData[$kolom->nama_kolom] ?? ''),
        };

        $nilaiScalar = fn ($nilai) => is_scalar($nilai) ? (string) $nilai : '';

        $aturanKlien = [];
        $nilaiAwal = [];
        foreach ($layanan->kolom as $kolomItem) {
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
        $isLayananGedung = ($layanan->kode ?? null) === '05_peminjaman_gedung';
        $modeGedungGabungan = \App\Services\PenerbitanService::MODE_GEDUNG_GABUNGAN;
        $modeGedungIzinSaja = \App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA;
        $jenisTujuanGedungLainnya = \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA;

        // Pastikan aturan klien selalu punya kondisi mode, agar tampilan dinamis ikut tab.
        if ($isLayananGedung) {
            foreach (['nama_gedung', 'ruangan_digunakan', 'jenis_tujuan_gedung'] as $namaKolomModeGabungan) {
                if (! isset($aturanKlien[$namaKolomModeGabungan])) {
                    continue;
                }
                $aturanKlien[$namaKolomModeGabungan]['kondisi'] = [
                    'kolom' => 'mode_layanan_gedung',
                    'nilai' => $modeGedungGabungan,
                    'operator' => '=',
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

        $berkasTerisi = [];
        foreach ($persyaratanPemohon as $syaratItem) {
            $kunciBerkas = 'berkas_' . $syaratItem->kode_slot;
            $aturanKlien[$kunciBerkas] = $syaratItem->konfigurasiKlien();
            $berkasTerisi[$kunciBerkas] = (bool) $pengajuan?->berkasAktif?->firstWhere('persyaratan_id', $syaratItem->id);
        }

        $anggotaAwal = old('anggota_kelompok', $draftData['anggota_kelompok'] ?? [
            ['nama' => $user->name, 'nim' => $profil?->nim ?? '', 'kontak' => $profil?->no_hp ?? '', 'is_ketua' => true],
            ['nama' => '', 'nim' => '', 'kontak' => '', 'is_ketua' => false],
        ]);

        $galatServer = collect($errors->messages())->map(fn ($pesan) => $pesan[0] ?? '')->all();
        $galatUmum = collect($galatServer)->except(array_keys($aturanKlien))->values();
        $adaGalatBerkas = collect($galatServer)->keys()->contains(fn ($kunci) => str_starts_with($kunci, 'berkas_'));
        $adaGalatKolom = collect($galatServer)->keys()->contains(fn ($kunci) => array_key_exists($kunci, $aturanKlien) && ! str_starts_with($kunci, 'berkas_'));

        $konfigurasiFormulir = [
            'langkahAwal' => ($adaGalatBerkas && ! $adaGalatKolom && $hasPersyaratan) ? 2 : 1,
            'totalLangkah' => count($langkahItems),
            'hasPersyaratan' => $hasPersyaratan,
            'aturan' => $aturanKlien,
            'nilai' => $nilaiAwal,
            'berkasTerisi' => $berkasTerisi,
            'galatServer' => $galatServer,
            'anggotaList' => array_values($anggotaAwal),
            'batasAnggota' => $layanan->batasAnggota(),
        ];

        $urlDraf = $pengajuan
            ? route($rutePrefix . '.ajukan.draf', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id])
            : route($rutePrefix . '.ajukan.draf', ['layanan' => $layanan->slug]);

        $isModeRevisi = in_array($pengajuan?->status, [\App\Enums\StatusPengajuan::PerluRevisi, \App\Enums\StatusPengajuan::Ditolak], true);
        $statusPersyaratanMap = $pengajuan?->statusPersyaratan?->keyBy('persyaratan_id') ?? collect();
        $adalahYudisium = $layanan->kode === '15_16';
        $pendaftaranYudisium = $adalahYudisium ? $pengajuan?->yudisium : null;
        $tahapYudisium = $adalahYudisium ? ($pendaftaranYudisium?->tahap ?? 'Persiapan') : null;
        $daftarTurnitin = $adalahYudisium ? app(\App\Services\YudisiumService::class)->daftarTurnitinPilihan(auth()->user(), (string) ($pendaftaranYudisium?->judul_skripsi_id ?? '')) : [];
        $dosenPaNama = $pendaftaranYudisium?->dosenPa?->name ?? null;
        $pembimbingNama = $pendaftaranYudisium?->pembimbing_nama ?? null;
    @endphp

    <div
        x-data="formPengajuan({{ Js::from($konfigurasiFormulir) }})"
        @berkas-berubah="berkasBerubah($event.detail)"
        @pengajuan-tersimpan.window="perbaruiPengajuan($event.detail)"
        class="max-w-4xl mx-auto space-y-6"
    >
        <!-- Header Formulir -->
        <div class="border-b border-[#C9C5BE] pb-5 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#BB080B]">
                    <span>{{ $layanan->kode_surat_bawaan?->value ? 'Surat ' . $layanan->kode_surat_bawaan->value : 'Layanan Administrasi' }}</span>
                    <span>&bull;</span>
                    <span>{{ strtoupper($layanan->kelompok) }}</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">
                    Formulir {{ $layanan->nama }}
                </h1>
                <p class="text-xs sm:text-sm text-neutral-600 mt-1 max-w-2xl">
                    {{ $layanan->deskripsi }}
                </p>
            </div>
            @if(app(\App\Services\ContohDokumenRegistry::class)->punya($layanan))
                @php
                    $urlContohUtama = route('layanan.pratinjau-template', $layanan->slug);
                    $urlContohPik = route('layanan.pratinjau-template', [
                        'layanan' => $layanan->slug,
                        'varian' => 'izin-kegiatan',
                    ]);
                @endphp
                <div class="shrink-0">
                    <a
                        @if(($layanan->kode ?? null) === '05_peminjaman_gedung')
                            :href="nilai.mode_layanan_gedung === @js(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA) ? @js($urlContohPik) : @js($urlContohUtama)"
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
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border-2 border-[#F7DCB0] text-xs text-[#945B00] space-y-1">
                <div class="font-bold">Yudisium — tahap saat ini: {{ $tahapYudisium }}</div>
                <p class="text-neutral-700">
                    @if($tahapYudisium === 'Persiapan')
                        Unggah berkas, pilih bukti Turnitin dari Layanan 13, lalu kirim ke Dosen PA.
                        @if($dosenPaNama) Dosen PA Anda: <strong>{{ $dosenPaNama }}</strong>. @endif
                        @if($pembimbingNama) Pembimbing TA: <strong>{{ $pembimbingNama }}</strong> (tersinkron dari relasi akademik). @endif
                    @elseif($tahapYudisium === 'VerifikasiPa')
                        Berkas sedang diverifikasi Dosen PA satu per satu. Ajukan ke Fakultas terkunci sampai PA & Kaprodi menyetujui.
                    @elseif($tahapYudisium === 'MenungguKaprodi')
                        PA telah menyetujui. Menunggu persetujuan Kaprodi.
                    @elseif($tahapYudisium === 'RevisiMahasiswa')
                        Ada berkas yang perlu direvisi. Ganti berkas yang ditandai, lalu kirim ulang ke Dosen PA.
                    @elseif($tahapYudisium === 'SiapDiajukan')
                        PA & Kaprodi telah menyetujui; Surat Persetujuan Yudisium diterbitkan. Anda dapat Ajukan ke Fakultas.
                    @endif
                </p>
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
                                    :aria-selected="nilai.mode_layanan_gedung === @js($modeIzinSaja)"
                                    @click="nilai.mode_layanan_gedung = @js($modeIzinSaja); if (nilai.jenis_tujuan_gedung) { nilai.jenis_tujuan_gedung = ''; } if (nilai.instansi_tujuan_alamat) { nilai.instansi_tujuan_alamat = ''; } if (nilai.nama_gedung) { nilai.nama_gedung = ''; } if (nilai.ruangan_digunakan) { nilai.ruangan_digunakan = ''; }"
                                    :class="nilai.mode_layanan_gedung === @js($modeIzinSaja) ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'"
                                    class="min-h-[40px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors"
                                >
                                    {{ $modeIzinSaja }}
                                </button>
                            </div>
                            <p class="text-[11px] text-neutral-500" x-text="nilai.mode_layanan_gedung === @js($modeIzinSaja) ? 'Menghasilkan Surat Izin Kegiatan (PIK) saja.' : 'Menghasilkan Surat Permohonan Peminjaman (PP) dan Surat Izin Kegiatan (PIK).'"></p>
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
                                        $atributKondisi = 'x-show="nilai.mode_layanan_gedung === '.\Illuminate\Support\Js::from($modeGabungan).'" x-cloak';
                                    } elseif ($namaKolom === 'tempat_kegiatan') {
                                        $atributKondisi = 'x-show="nilai.mode_layanan_gedung === '.\Illuminate\Support\Js::from($modeIzinSaja).'" x-cloak';
                                    } elseif ($namaKolom === 'instansi_tujuan_alamat') {
                                        $atributKondisi = 'x-show="nilai.mode_layanan_gedung === '.\Illuminate\Support\Js::from($modeGabungan).' && nilai.jenis_tujuan_gedung === '.\Illuminate\Support\Js::from($jenisTujuanGedungLainnya).'" x-cloak';
                                    }
                                }
                            @endphp

                            @if($isLayananGedung && $namaKolom === 'mode_layanan_gedung')
                                @continue
                            @endif

                            @if(in_array($namaKolom, $kolomJamDigabung, true))
                                @continue
                            @endif

                            <!-- Kolom Gabungan Tanggal & Jam 24-Jam -->
                            @if(isset($pasanganTanggalJam[$namaKolom]))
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
                                        $nilaiTanggalJamTampil = ($nilaiTanggalJam && $nilaiJam)
                                            ? \Carbon\Carbon::parse($nilaiTanggalJam)->format('d/m/Y') . ' ' . $nilaiJam
                                            : '';
                                    @endphp
                                    <input type="hidden" name="{{ $namaKolom }}" :value="nilai['{{ $namaKolom }}']">
                                    <input type="hidden" name="{{ $namaJam }}" :value="nilai['{{ $namaJam }}']">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            value="{{ $nilaiTanggalJamTampil }}"
                                            placeholder="dd/mm/yyyy HH:mm"
                                            autocomplete="off"
                                            x-init="window.initDateTimePicker && window.initDateTimePicker($el)"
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
                                </div>

                            <!-- Kolom Teks Pendek -->
                            @elseif($kolom->tipe_kolom->value === 'teks' || $kolom->tipe_kolom->value === 'teks_pendek')
                                <div class="space-y-1.5 {{ in_array($namaKolom, ['keperluan', 'tujuan_surat', 'instansi', 'judul', 'nama_instansi']) ? 'md:col-span-2' : '' }}" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="text" 
                                        name="{{ $namaKolom }}" 
                                        x-model="nilai['{{ $namaKolom }}']"
                                        placeholder="Ketik {{ strtolower($kolom->label) }}..."
                                        @if($namaKolom === 'no_hp')
                                            inputmode="numeric" maxlength="13" pattern="[0-9]*" autocomplete="off"
                                        @endif
                                        @blur="sentuhField('{{ $namaKolom }}')"
                                        @input="ubahField('{{ $namaKolom }}')"
                                        :aria-invalid="galat('{{ $namaKolom }}') ? 'true' : 'false'"
                                        :class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] focus:border-[#BB080B] transition-all"
                                    >
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Teks Panjang (Area Teks) -->
                            @elseif($kolom->tipe_kolom->value === 'area_teks' || $kolom->tipe_kolom->value === 'teks_panjang')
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

                            <!-- Kolom Pilihan Dropdown -->
                            @elseif($kolom->tipe_kolom->value === 'pilihan')
                                <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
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
                                        @foreach($kolom->opsiPilihan() as $opsi)
                                            <option value="{{ $opsi }}" {{ ($nilaiAwal[$namaKolom] ?? '') === $opsi ? 'selected' : '' }}>{{ $opsi }}</option>
                                        @endforeach
                                    </select>
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Pilih Dosen -->
                            @elseif($kolom->tipe_kolom->value === 'pilih_dosen')
                                <div class="space-y-1.5 md:col-span-2" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <x-pemilih-dosen
                                        :name="$namaKolom"
                                        :label="$kolom->label"
                                        :wajib="$kolom->wajib"
                                        :selected="$nilaiAwal[$namaKolom] ?? null"
                                        :prodi-id="$user->profilMahasiswa?->prodi_id ?? $user->profilDosen?->prodi_id"
                                        x-model="nilai['{{ $namaKolom }}']"
                                        @change="sentuhField('{{ $namaKolom }}'); ubahField('{{ $namaKolom }}')"
                                        @blur="sentuhField('{{ $namaKolom }}')"
                                        x-bind:class="galat('{{ $namaKolom }}') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : ''"
                                    />
                                    <x-galat-kolom :nama="$namaKolom" />
                                </div>

                            <!-- Kolom Angka -->
                            @elseif($kolom->tipe_kolom->value === 'angka')
                                <div class="space-y-1.5" {!! $atributKondisi !!} :data-field-error="galat('{{ $namaKolom }}') ? 'true' : 'false'">
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="number" 
                                        name="{{ $namaKolom }}" 
                                        @if($namaKolom === 'jumlah_anggota')
                                            min="{{ $layanan->batasAnggota()['min'] }}"
                                            max="{{ $layanan->batasAnggota()['max'] }}"
                                            step="1"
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
                            class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] transition-colors"
                        >
                            Simpan Draf Saja
                        </button>

                        <button 
                            type="button" 
                            @click="lanjut(1)"
                            class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs"
                        >
                            Lanjutkan ke Tahap Berikutnya &rarr;
                        </button>
                    </div>
                </div>
            </div>

            <!-- ================= LANGKAH 2: PERSYARATAN BERKAS (JIKA ADA) ================= -->
            @if($hasPersyaratan)
                <div x-show="langkahAktif === 2" x-cloak class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-6">
                        <div class="border-b border-[#C9C5BE]/60 pb-3">
                            <h2 class="text-base font-bold text-[#191919]">Unggah Berkas Persyaratan</h2>
                            <p class="text-xs text-neutral-500">
                                Unggah dokumen pendukung sesuai format dan ukuran batas maksimal yang ditentukan.
                            </p>
                        </div>

                        <div class="space-y-4">
                            @foreach($persyaratanPemohon as $syarat)
                                @if($adalahYudisium && $syarat->kode_slot === 'bukti_upload_repositori')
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
                                        <form method="POST" action="{{ $pengajuan ? route('dasbor.mahasiswa.yudisium.pilih-turnitin', $pengajuan) : '#' }}" class="p-4 rounded-xl border border-[#C9C5BE] bg-white space-y-2">
                                            @csrf
                                            <label class="block text-sm font-medium">Bukti Turnitin — pilih dari pengajuan Layanan 13 Anda (manual)</label>
                                            <select name="pengajuan_turnitin_id" required class="w-full border border-[#C9C5BE] rounded-lg px-3 py-2 text-sm">
                                                <option value="">— Pilih pengajuan Turnitin —</option>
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
                                            <button class="px-4 py-2 rounded-lg bg-[#191919] text-white text-xs font-semibold">Pilih Bukti Ini</button>
                                        </form>
                                    @else
                                    <x-unggah-berkas 
                                        :persyaratan="$syarat"
                                        :berkas="$berkasSyarat"
                                        :dapat-diedit="true"
                                        :template-url="$syarat->templateUntuk(auth()->user()) ? route('layanan.template-unduh', $syarat) : null"
                                        :unggah-url="route('berkas.unggah', array_filter([
                                            'persyaratan' => $syarat->id,
                                            'pengajuan' => $pengajuan?->id,
                                        ]))"
                                        :hapus-url="$berkasSyarat ? route('berkas.hapus', $berkasSyarat) : null"
                                    />
                                    @endif
                                    <x-galat-kolom :nama="$kunciBerkas" />
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-[#C9C5BE]/60">
                            <button 
                                type="button" 
                                @click="langkahAktif = 1"
                                class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                            >
                                &larr; Kembali ke Form
                            </button>

                            <button 
                                type="button" 
                                @click="lanjut(2)"
                                class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609]"
                            >
                                Periksa Ringkasan &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- ================= LANGKAH TERAKHIR: PRATINJAU & KONFIRMASI ================= -->
            <div x-show="(hasPersyaratan && langkahAktif === 3) || (!hasPersyaratan && langkahAktif === 2)" x-cloak class="space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-6">
                    <div class="border-b border-[#C9C5BE]/60 pb-3">
                        <h2 class="text-base font-bold text-[#191919]">Konfirmasi & Pernyataan Kebenaran Data</h2>
                        <p class="text-xs text-neutral-500">
                            Periksa kembali seluruh data sebelum diserahkan. Setelah diajukan secara resmi, Anda akan menerima Nomor Tiket Pelayanan FRS.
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

                    @if($layanan->kerangka_pdf !== 'tanpa_dokumen')
                        @php
                            $urlPratinjau = route($rutePrefix.'.ajukan.pratinjau', $layanan->slug);
                            $pratinjauGedung = $layanan->kode === '05_peminjaman_gedung';
                        @endphp
                        <div class="rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 p-4 space-y-3">
                            <div>
                                <h3 class="text-sm font-bold text-[#191919]">Pratinjau surat</h3>
                                <p class="text-xs text-neutral-600 mt-1 leading-relaxed">
                                    Buka draf surat dari isian di layar ini. Pratinjau bertanda draf, belum ditandatangani, dan tidak menyimpan permohonan.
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
                                        x-show="nilai.mode_layanan_gedung === @js($modeGedungGabungan)"
                                        x-cloak
                                        class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8]"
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
                                        class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8]"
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
                                        class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8]"
                                    >
                                        Pratinjau Surat
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Final Submit -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[#C9C5BE]/60">
                        <button 
                            type="button" 
                            @click="langkahAktif = hasPersyaratan ? 2 : 1"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                        >
                            &larr; Periksa Kembali Isian
                        </button>

                        <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                            <button 
                                type="submit" 
                                data-draf="true"
                                formaction="{{ $urlDraf }}"
                                class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                            >
                                {{ $isModeRevisi ? 'Simpan Perubahan Sementara' : 'Simpan Draf' }}
                            </button>

                            <button 
                                type="submit" 
                                class="px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all shadow-md flex items-center gap-2"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $isModeRevisi ? 'Kirim Ulang Pengajuan' : 'Ajukan Permohonan Resmi' }}</span>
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
                    aturan: konfigurasi.aturan,
                    nilai: konfigurasi.nilai,
                    berkasTerisi: konfigurasi.berkasTerisi,
                    galatServer: konfigurasi.galatServer,
                    anggotaList: konfigurasi.anggotaList,
                    batasAnggota: konfigurasi.batasAnggota,
                    sentuh: {},
                    sudahCoba: { 1: false, 2: false },

                    init() {
                        if (this.aturan.jumlah_anggota) {
                            this.nilai.jumlah_anggota = String(this.anggotaList.length);
                        }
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
                        return this.aturan[nama] && this.aturan[nama].tipe === 'berkas' ? 2 : 1;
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

                        const pesanAturan = this.galatAturan(aturan, String(nilai).trim());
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

                    galatAturan(aturan, teks) {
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

                    berkasBerubah(detail) {
                        const nama = 'berkas_' + detail.slot;
                        this.berkasTerisi[nama] = detail.terisi;
                        this.sentuh[nama] = true;
                        delete this.galatServer[nama];
                    },

                    perbaruiPengajuan(detail) {
                        if (!detail || !detail.kirim_url) {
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
                        // Pratinjau tidak boleh jadi navigasi POST: penampil PDF Chrome
                        // memuat ulang URL itu lewat GET dan menampilkan "Failed to load PDF document".
                        if (this.adalahPratinjau(event)) {
                            event.preventDefault();
                            this.bukaPratinjau(event);

                            return;
                        }

                        // Draf boleh dikirim dengan isian belum lengkap;
                        // validasi ketat hanya untuk pengajuan resmi.
                        // Fallback: event.submitter bisa null (Enter / quirk browser).
                        if (this.adalahAksiRingan(event)) {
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
