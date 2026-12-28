<x-layouts.app>
    <x-slot:title>Verifikasi Tiket {{ $pengajuan->nomor_tiket }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Admin Fakultas', 'url' => route('dasbor')],
            ['label' => 'Antrean Verifikasi', 'url' => route('dasbor.admin-fakultas.antrean.index')],
            ['label' => $pengajuan->nomor_tiket]
        ]
    </x-slot:breadcrumbs>

    @php
        $snapshot = $pengajuan->snapshot_data ?? [];
        $pemohonData = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama,
            'semester' => $pengajuan->user?->profilMahasiswa?->semester_berjalan,
            'tahun_akademik' => 'Ganjil 2026/2027',
        ];
        $formData = $snapshot['data_form'] ?? [];
        $rincianForm = $rincianForm ?? $pengajuan->rincianFormUntukTampilan([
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
        ]);
        
        $persyaratanPemohon = $layanan->persyaratan->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin);
        $semuaSyaratWajibSesuai = true;
        foreach($persyaratanPemohon->where('wajib', true) as $syarat) {
            $statusItem = $statusPersyaratan[$syarat->id] ?? null;
            if (!$statusItem || $statusItem->status->value !== 'Sesuai') {
                $semuaSyaratWajibSesuai = false;
                break;
            }
        }

        $linimasaData = $pengajuan->linimasa
            ->map(fn ($l) => $pengajuan->formatEntriLinimasa($l))
            ->toArray();
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto">
        @php
            $isTurnitin = $pengajuan->adalahLayananTurnitin();
            $sedangDiprosesTurnitin = $pengajuan->sedangDiprosesTurnitin();
            $sudahSelesaiTurnitin = $pengajuan->sudahSelesaiTurnitin();
            $isYudisium = $pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium';
            $pendaftaranYudisium = $isYudisium ? $pengajuan->yudisium : null;
            $kelulusanYudisiumLengkap = $pendaftaranYudisium
                && ! empty($pendaftaranYudisium->ipk_kumulatif)
                && ! empty($pendaftaranYudisium->total_sks_lulus)
                && ! empty($pendaftaranYudisium->tanggal_lulus);
            $badgeHeader = $pengajuan->badgeStatusTampilan();
        @endphp
        <!-- Header Pengajuan & Status Penguncian -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[#191919]">
                        {{ $pengajuan->nomor_tiket }}
                    </span>
                    <x-badge
                        :status="$pengajuan->status->value"
                        :label="$badgeHeader['label']"
                        :varian="$badgeHeader['varian']"
                    />
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] mt-2">
                    {{ $layanan->nama }}
                </h1>
                <p class="text-xs text-neutral-500">
                    Pemohon: <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? $pengajuan->user?->name }}</strong>
                    &bull; NIM: <span class="font-mono text-[#191919]">{{ $pemohonData['nim'] ?? '-' }}</span>
                    &bull; Masuk: <span class="font-medium text-[#191919]">{{ $pengajuan->created_at ? $pengajuan->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span class="text-xs text-neutral-500">
                    Diproses oleh: <strong class="text-[#191919]">{{ $pengajuan->diprosesOleh?->name ?? Auth::user()->name }}</strong>
                </span>
                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.lepas-kunci', $pengajuan->id) }}">
                    @csrf
                    <button 
                        type="submit" 
                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Lepas Kunci
                    </button>
                </form>
            </div>
        </div>

        @if($isTurnitin)
            <x-stepper-turnitin :pengajuan="$pengajuan" />
        @endif

        @if($butuhTtdLuar ?? false)
            <x-stepper-ttd-luar :pengajuan="$pengajuan" />
        @endif

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
        @endif

        @php
            $kunciErrorPenerima = ['pencantuman_penerima', 'nama_pimpinan_tujuan', 'jabatan_pimpinan_tujuan', 'jenis_tujuan_gedung', 'instansi_tujuan_alamat', 'penerima_gedung'];
            $kunciErrorIsian = collect($kolomIsianEditable ?? [])
                ->pluck('nama_kolom')
                ->merge(['isian_formulir', 'pencantuman_penerima', 'nama_pimpinan_tujuan', 'jabatan_pimpinan_tujuan', 'jenis_tujuan_gedung', 'instansi_tujuan_alamat', 'penerima_gedung'])
                ->unique()
                ->values()
                ->all();
            $kunciErrorYudisium = $isYudisium ? ['ipk', 'total_sks', 'tanggal_lulus', 'dosen_pa', 'yudisium'] : [];
            $errorUmum = collect($errors->messages())
                ->except(array_merge($kunciErrorPenerima, $kunciErrorIsian, $kunciErrorYudisium))
                ->flatten()
                ->values();
        @endphp
        @if($errorUmum->isNotEmpty())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                <div class="font-bold">Perhatian:</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errorUmum as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ================= SEKSI 1: RINGKASAN FORMULIR & DATA SNAPSHOT ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="border-b border-[#C9C5BE]/60 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Ringkasan Biodata & Permohonan Pemohon</h2>
                    <p class="text-xs text-neutral-500">Snapshot data akademik saat permohonan diserahkan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs">
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Nama Mahasiswa:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">NIM:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['nim'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Program Studi:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['prodi'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Semester Berjalan:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['semester'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Tahun Akademik:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['tahun_akademik'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Nomor WhatsApp:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['kontak_cetak'] ?? $pemohonData['whatsapp_cetak'] ?? '-' }}</strong>
                </div>
            </div>

            <!-- Isian Form Spesifik -->
            @if(!empty($rincianForm) || ($bisaEditIsianFormulir ?? false))
                @php
                    $formDataIsian = $formData ?? [];
                    $bukaEditIsian = (bool) session('buka_edit_isian', false) || $errors->hasAny($kunciErrorIsian);
                    $pencantumanIsianAwal = old(
                        'pencantuman_penerima',
                        $formDataIsian['pencantuman_penerima']
                            ?? ((($formDataIsian['nama_pimpinan_tujuan'] ?? null) || ($formDataIsian['jabatan_pimpinan_tujuan'] ?? null)) ? 'nama_pejabat' : 'instansi')
                    );
                    $namaPimpinanIsian = old('nama_pimpinan_tujuan', $formDataIsian['nama_pimpinan_tujuan'] ?? '');
                    $jabatanPimpinanIsian = old('jabatan_pimpinan_tujuan', $formDataIsian['jabatan_pimpinan_tujuan'] ?? '');
                    $isLayananGedung = ($layanan->kode ?? null) === '05_peminjaman_gedung';
                    $kolomTujuanGedung = ['jenis_tujuan_gedung', 'instansi_tujuan_alamat'];
                    $nilaiEditAwal = [];
                    $aturanEdit = [];
                    foreach (($kolomIsianEditable ?? []) as $kolomEdit) {
                        $nilaiEditAwal[$kolomEdit->nama_kolom] = (string) old(
                            $kolomEdit->nama_kolom,
                            $formDataIsian[$kolomEdit->nama_kolom] ?? ''
                        );
                        $aturanEdit[$kolomEdit->nama_kolom] = $kolomEdit->konfigurasiKlien();
                    }
                    if ($isLayananGedung && ($nilaiEditAwal['mode_layanan_gedung'] ?? '') === '') {
                        $nilaiEditAwal['mode_layanan_gedung'] = \App\Services\PenerbitanService::MODE_GEDUNG_GABUNGAN;
                    }
                    if (
                        $isLayananGedung
                        && ($nilaiEditAwal['mode_layanan_gedung'] ?? '') !== \App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA
                        && ($nilaiEditAwal['jenis_tujuan_gedung'] ?? '') === ''
                    ) {
                        $penerimaLamaIsian = (string) ($formDataIsian['penerima_gedung'] ?? '');
                        $nilaiEditAwal['jenis_tujuan_gedung'] = (
                            $penerimaLamaIsian !== ''
                            && $penerimaLamaIsian !== \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT
                        )
                            ? \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                            : \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                        if (
                            $nilaiEditAwal['jenis_tujuan_gedung'] === \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                            && ($nilaiEditAwal['instansi_tujuan_alamat'] ?? '') === ''
                        ) {
                            $nilaiEditAwal['instansi_tujuan_alamat'] = $penerimaLamaIsian;
                        }
                    }

                    $petaKolomEdit = collect($kolomIsianEditable ?? [])->keyBy('nama_kolom');
                    $pasanganTanggalJamEdit = [];
                    if ($petaKolomEdit->has('tanggal_mulai') && $petaKolomEdit->has('waktu_mulai')) {
                        $pasanganTanggalJamEdit['tanggal_mulai'] = $petaKolomEdit->get('waktu_mulai');
                    }
                    if ($petaKolomEdit->has('tanggal_selesai') && $petaKolomEdit->has('waktu_selesai')) {
                        $pasanganTanggalJamEdit['tanggal_selesai'] = $petaKolomEdit->get('waktu_selesai');
                    }
                    $kolomJamDigabungEdit = collect($pasanganTanggalJamEdit)->map->nama_kolom->all();

                    $formatTampilTanggalJamEdit = static function (string $tanggal, string $jam): string {
                        $tanggal = trim($tanggal);
                        $jam = trim(str_replace('.', ':', $jam));
                        if ($tanggal === '') {
                            return '';
                        }
                        try {
                            $tgl = \Carbon\Carbon::parse($tanggal)->format('d/m/Y');
                        } catch (\Throwable) {
                            return '';
                        }
                        if ($jam !== '' && preg_match('/^(\d{1,2}):(\d{2})$/', $jam, $cocok) === 1) {
                            return $tgl.' '.sprintf('%02d:%02d', (int) $cocok[1], (int) $cocok[2]);
                        }

                        return $tgl.' 00:00';
                    };
                @endphp
                <div
                    id="seksi-rincian-isian"
                    class="space-y-3 pt-3 border-t border-[#C9C5BE]/60 scroll-mt-24"
                    x-data="{
                        modeEdit: {{ $bukaEditIsian ? 'true' : 'false' }},
                        tampilPeringatan: {{ $errors->hasAny($kunciErrorIsian) ? 'true' : 'false' }},
                        pencantuman: @js($pencantumanIsianAwal),
                        nilai: @js($nilaiEditAwal),
                        aturan: @js($aturanEdit),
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
                        aturTanggalJam(namaTanggal, namaJam, val) {
                            const cocok = /^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/.exec(String(val ?? '').trim());
                            if (!cocok) {
                                this.nilai[namaTanggal] = '';
                                this.nilai[namaJam] = '';
                            } else {
                                this.nilai[namaTanggal] = `${cocok[3]}-${cocok[2]}-${cocok[1]}`;
                                this.nilai[namaJam] = `${cocok[4]}.${cocok[5]}`;
                            }
                        },
                        batalkanEdit() {
                            this.modeEdit = false;
                            this.tampilPeringatan = false;
                        }
                    }"
                >
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Rincian Isian Formulir</h3>
                        @if($bisaEditIsianFormulir ?? false)
                            <button
                                type="button"
                                x-show="!modeEdit"
                                @click="modeEdit = true"
                                class="min-h-[32px] px-2.5 py-1 rounded-lg border border-[#C9C5BE] text-[11px] font-semibold text-[#1B4D89] hover:bg-[#F0EDE8] transition-colors"
                            >
                                Edit
                            </button>
                        @endif
                    </div>

                    @if(session('status_isian'))
                        <x-alert tipe="sukses" :pesan="session('status_isian')" bisa-ditutup />
                    @endif

                    @if($errors->hasAny($kunciErrorIsian))
                        <div
                            x-show="tampilPeringatan"
                            x-cloak
                            class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1"
                            role="alert"
                        >
                            <div class="font-bold">Perhatian:</div>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach(collect($errors->messages())->only($kunciErrorIsian)->flatten() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div x-show="!modeEdit" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        @foreach($rincianForm as $item)
                            <div class="p-3 rounded-xl bg-white border border-[#C9C5BE] {{ $item['lebar_penuh'] ? 'md:col-span-2' : '' }}">
                                <span class="text-neutral-500 block {{ $item['gunakan_capitalize'] ? 'capitalize' : '' }} text-[11px]">{{ $item['label'] }}:</span>
                                <span class="font-semibold text-[#191919] mt-0.5 block leading-relaxed">{{ $item['nilai'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if($bisaEditIsianFormulir ?? false)
                        <template x-if="modeEdit">
                        <form
                            method="POST"
                            action="{{ route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id) }}"
                            class="space-y-4"
                        >
                            @csrf
                            @if($layananBerYth ?? false)
                                <div class="space-y-3 p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/30">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Penerima Surat (Yth.)</p>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" @click="pencantuman = 'instansi'" :class="pencantuman === 'instansi' ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'" class="min-h-[36px] px-3 py-1.5 rounded-xl border text-xs font-semibold transition-colors">Instansi Tujuan</button>
                                        <button type="button" @click="pencantuman = 'nama_pejabat'" :class="pencantuman === 'nama_pejabat' ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'" class="min-h-[36px] px-3 py-1.5 rounded-xl border text-xs font-semibold transition-colors">Nama Pejabat</button>
                                    </div>
                                    <input type="hidden" name="pencantuman_penerima" x-bind:value="pencantuman">
                                    @error('pencantuman_penerima')
                                        <p class="text-xs text-[#BB080B]">{{ $message }}</p>
                                    @enderror

                                    <div x-show="pencantuman === 'nama_pejabat'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label for="isian_nama_pimpinan_tujuan" class="block text-xs font-bold text-[#191919] mb-1">Nama Pimpinan Tujuan</label>
                                            <input
                                                id="isian_nama_pimpinan_tujuan"
                                                type="text"
                                                name="nama_pimpinan_tujuan"
                                                value="{{ $namaPimpinanIsian }}"
                                                placeholder="Contoh: Ir. Bambang"
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has('nama_pimpinan_tujuan') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            >
                                            @error('nama_pimpinan_tujuan')
                                                <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <label for="isian_jabatan_pimpinan_tujuan" class="block text-xs font-bold text-[#191919] mb-1">Jabatan Tujuan</label>
                                            <input
                                                id="isian_jabatan_pimpinan_tujuan"
                                                type="text"
                                                name="jabatan_pimpinan_tujuan"
                                                value="{{ $jabatanPimpinanIsian }}"
                                                list="daftar-jabatan-tujuan-isian"
                                                placeholder="Contoh: Kepala Direktorat"
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has('jabatan_pimpinan_tujuan') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            >
                                            <datalist id="daftar-jabatan-tujuan-isian">
                                                <option value="Kepala Direktorat"></option>
                                                <option value="Pimpinan"></option>
                                                <option value="Kepala Bagian"></option>
                                                <option value="HRD"></option>
                                            </datalist>
                                            @error('jabatan_pimpinan_tujuan')
                                                <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    @if($isLayananGedung)
                                        <div
                                            class="space-y-3 pt-1"
                                            x-show="nilai.mode_layanan_gedung !== @js(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA)"
                                            x-cloak
                                        >
                                            <div>
                                                <label for="isian_jenis_tujuan_gedung" class="block text-xs font-bold text-[#191919] mb-1">
                                                    Tujuan Surat (Yth.) <span class="text-[#BB080B]">*</span>
                                                </label>
                                                <select
                                                    id="isian_jenis_tujuan_gedung"
                                                    name="jenis_tujuan_gedung"
                                                    x-model="nilai.jenis_tujuan_gedung"
                                                    :required="nilai.mode_layanan_gedung !== @js(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA)"
                                                    class="w-full px-3 py-2 rounded-xl border {{ $errors->has('jenis_tujuan_gedung') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                                >
                                                    <option value="{{ \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT }}">{{ \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT }}</option>
                                                    <option value="{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}">{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}</option>
                                                </select>
                                                @error('jenis_tujuan_gedung')
                                                    <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div x-show="nilai.jenis_tujuan_gedung === '{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}'" x-cloak>
                                                <label for="isian_instansi_tujuan_alamat" class="block text-xs font-bold text-[#191919] mb-1">
                                                    Alamat / Instansi Tujuan <span class="text-[#BB080B]">*</span>
                                                </label>
                                                <textarea
                                                    id="isian_instansi_tujuan_alamat"
                                                    name="instansi_tujuan_alamat"
                                                    rows="3"
                                                    x-model="nilai.instansi_tujuan_alamat"
                                                    :required="nilai.mode_layanan_gedung !== @js(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA) && nilai.jenis_tujuan_gedung === '{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}'"
                                                    class="w-full px-3 py-2 rounded-xl border {{ $errors->has('instansi_tujuan_alamat') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                                    placeholder="Contoh:&#10;Kepala Bagian Sarana Prasarana&#10;Universitas Teknologi Sumbawa"
                                                ></textarea>
                                                @error('instansi_tujuan_alamat')
                                                    <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                    @endif

                                </div>
                            @endif

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                                @foreach($kolomIsianEditable as $kolom)
                                    @if($isLayananGedung && in_array($kolom->nama_kolom, $kolomTujuanGedung, true))
                                        @continue
                                    @endif
                                    @if(in_array($kolom->nama_kolom, $kolomJamDigabungEdit, true))
                                        @continue
                                    @endif
                                    @php
                                        $namaKolomEdit = $kolom->nama_kolom;
                                        $nilaiKolom = $nilaiEditAwal[$namaKolomEdit] ?? '';
                                        $lebarPenuh = in_array($kolom->tipe_kolom->value, ['area_teks'], true)
                                            || in_array($namaKolomEdit, ['judul_penelitian', 'judul_tugas', 'alamat_instansi', 'instansi_tujuan_alamat', 'keperluan', 'alasan', 'tempat_kegiatan', 'tanggal_mulai', 'tanggal_selesai'], true);
                                        $punyaKondisi = ! empty($kolom->kondisi_kolom);
                                        $atributTampilMode = '';
                                        if ($isLayananGedung && in_array($namaKolomEdit, ['nama_gedung', 'ruangan_digunakan'], true)) {
                                            $atributTampilMode = 'x-show="nilai.mode_layanan_gedung !== '.\Illuminate\Support\Js::from(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA).'" x-cloak';
                                        } elseif ($isLayananGedung && $namaKolomEdit === 'tempat_kegiatan') {
                                            $atributTampilMode = 'x-show="nilai.mode_layanan_gedung === '.\Illuminate\Support\Js::from(\App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA).'" x-cloak';
                                        } elseif ($punyaKondisi) {
                                            $atributTampilMode = 'x-show="kolomAktif('.\Illuminate\Support\Js::from($namaKolomEdit).')" x-cloak';
                                        }
                                    @endphp

                                    @if(isset($pasanganTanggalJamEdit[$namaKolomEdit]))
                                        @php
                                            $kolomJamEdit = $pasanganTanggalJamEdit[$namaKolomEdit];
                                            $namaJamEdit = $kolomJamEdit->nama_kolom;
                                            $labelGabunganEdit = str_starts_with($kolom->label, 'Tanggal ')
                                                ? 'Tanggal & Jam '.substr($kolom->label, strlen('Tanggal '))
                                                : $kolom->label.' & Jam';
                                            $tampilTanggalJamEdit = $formatTampilTanggalJamEdit(
                                                (string) ($nilaiEditAwal[$namaKolomEdit] ?? ''),
                                                (string) ($nilaiEditAwal[$namaJamEdit] ?? '')
                                            );
                                        @endphp
                                        <div class="{{ $lebarPenuh ? 'md:col-span-2' : '' }}" {!! $atributTampilMode !!}>
                                            <label for="isian_{{ $namaKolomEdit }}_tampil" class="block text-xs font-bold text-[#191919] mb-1">
                                                {{ $labelGabunganEdit }} (WITA)
                                                @if($kolom->wajib || $kolomJamEdit->wajib)<span class="text-[#BB080B]">*</span>@endif
                                            </label>
                                            <input type="hidden" name="{{ $namaKolomEdit }}" :value="nilai['{{ $namaKolomEdit }}']">
                                            <input type="hidden" name="{{ $namaJamEdit }}" :value="nilai['{{ $namaJamEdit }}']">
                                            <input
                                                id="isian_{{ $namaKolomEdit }}_tampil"
                                                type="text"
                                                value="{{ $tampilTanggalJamEdit }}"
                                                placeholder="dd/mm/yyyy HH:mm"
                                                autocomplete="off"
                                                x-init="window.initDateTimePicker && window.initDateTimePicker($el)"
                                                @input="aturTanggalJam('{{ $namaKolomEdit }}', '{{ $namaJamEdit }}', $el.value)"
                                                @change="aturTanggalJam('{{ $namaKolomEdit }}', '{{ $namaJamEdit }}', $el.value)"
                                                class="w-full px-3 py-2 rounded-xl border {{ ($errors->has($namaKolomEdit) || $errors->has($namaJamEdit)) ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs font-mono text-[#191919]"
                                            >
                                            @error($namaKolomEdit)
                                                <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                            @enderror
                                            @error($namaJamEdit)
                                                <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        @continue
                                    @endif

                                    <div
                                        class="{{ $lebarPenuh ? 'md:col-span-2' : '' }}"
                                        {!! $atributTampilMode !!}
                                    >
                                        <label for="isian_{{ $namaKolomEdit }}" class="block text-xs font-bold text-[#191919] mb-1">
                                            {{ $kolom->label }}
                                            @if($kolom->wajib)<span class="text-[#BB080B]">*</span>@endif
                                        </label>

                                        @if($kolom->tipe_kolom === \App\Enums\TipeKolom::AreaTeks)
                                            <textarea
                                                id="isian_{{ $namaKolomEdit }}"
                                                name="{{ $namaKolomEdit }}"
                                                rows="3"
                                                x-model="nilai.{{ $namaKolomEdit }}"
                                                @if($kolom->wajib && ! $punyaKondisi) required @endif
                                                @if($kolom->wajib && $punyaKondisi) :required="kolomAktif(@js($namaKolomEdit))" @endif
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has($namaKolomEdit) ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            ></textarea>
                                        @elseif($kolom->tipe_kolom === \App\Enums\TipeKolom::Tanggal)
                                            {{-- Jangan pakai x-model bersama Flatpickr altInput agar nilai awal pemohon tidak terhapus. --}}
                                            <input
                                                id="isian_{{ $namaKolomEdit }}"
                                                type="text"
                                                name="{{ $namaKolomEdit }}"
                                                value="{{ $nilaiKolom }}"
                                                x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, { onChange: (_dates, str) => { nilai['{{ $namaKolomEdit }}'] = str; } })"
                                                @if($kolom->wajib && ! $punyaKondisi) required @endif
                                                @if($kolom->wajib && $punyaKondisi) :required="kolomAktif(@js($namaKolomEdit))" @endif
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has($namaKolomEdit) ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            >
                                        @elseif($kolom->tipe_kolom === \App\Enums\TipeKolom::Pilihan)
                                            <select
                                                id="isian_{{ $namaKolomEdit }}"
                                                name="{{ $namaKolomEdit }}"
                                                x-model="nilai.{{ $namaKolomEdit }}"
                                                @if($kolom->wajib && ! $punyaKondisi) required @endif
                                                @if($kolom->wajib && $punyaKondisi) :required="kolomAktif(@js($namaKolomEdit))" @endif
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has($namaKolomEdit) ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            >
                                                <option value="">— Pilih —</option>
                                                @foreach($kolom->opsiPilihan() as $opsi)
                                                    <option value="{{ $opsi }}">{{ $opsi }}</option>
                                                @endforeach
                                            </select>
                                        @elseif(in_array($kolom->tipe_kolom, [\App\Enums\TipeKolom::Angka, \App\Enums\TipeKolom::Persen], true))
                                            @php
                                                $ringkasanAngkaEdit = $kolom->ringkasanAturan();
                                                $stepAngkaEdit = $ringkasanAngkaEdit['bulat'] ? '1' : 'any';
                                            @endphp
                                            <input
                                                id="isian_{{ $namaKolomEdit }}"
                                                type="number"
                                                @if($ringkasanAngkaEdit['min'] !== null) min="{{ $ringkasanAngkaEdit['min'] }}" @endif
                                                @if($ringkasanAngkaEdit['max'] !== null) max="{{ $ringkasanAngkaEdit['max'] }}" @endif
                                                step="{{ $stepAngkaEdit }}"
                                                name="{{ $namaKolomEdit }}"
                                                x-model="nilai.{{ $namaKolomEdit }}"
                                                @if($kolom->wajib && ! $punyaKondisi) required @endif
                                                @if($kolom->wajib && $punyaKondisi) :required="kolomAktif(@js($namaKolomEdit))" @endif
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has($namaKolomEdit) ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            >
                                        @else
                                            @php
                                                $isKolomIpkEdit = $kolom->apakahKolomIpk();
                                            @endphp
                                            <input
                                                id="isian_{{ $namaKolomEdit }}"
                                                type="text"
                                                name="{{ $namaKolomEdit }}"
                                                x-model="nilai.{{ $namaKolomEdit }}"
                                                @if($isKolomIpkEdit)
                                                    inputmode="decimal"
                                                    maxlength="4"
                                                    autocomplete="off"
                                                    placeholder="Contoh: 3.75"
                                                    @keydown="if (!($event.ctrlKey || $event.metaKey || $event.altKey || ['Backspace','Delete','Tab','Enter','Escape','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes($event.key))) { const sel = $el.value.slice($el.selectionStart ?? 0, $el.selectionEnd ?? 0); if (!/^[0-9.]$/.test($event.key) || ($event.key === '.' && $el.value.includes('.') && !sel.includes('.'))) { $event.preventDefault(); } }"
                                                @elseif(($pengajuan->layanan?->kode === '10' && $namaKolomEdit === 'tahun_akademik_mulai') || ($pengajuan->layanan?->kode === '11' && $namaKolomEdit === 'tahun_akademik_aktif') || ($pengajuan->layanan?->kode === '12' && $namaKolomEdit === 'tahun_akademik_pindah'))
                                                    inputmode="numeric"
                                                    maxlength="9"
                                                    placeholder="Contoh: 2026/2027"
                                                @endif
                                                @if($kolom->wajib && ! $punyaKondisi) required @endif
                                                @if($kolom->wajib && $punyaKondisi) :required="kolomAktif(@js($namaKolomEdit))" @endif
                                                class="w-full px-3 py-2 rounded-xl border {{ $errors->has($namaKolomEdit) ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                            >
                                            @if($isKolomIpkEdit)
                                                <p class="text-[11px] text-neutral-500 mt-1">Gunakan titik (.) sebagai pemisah desimal</p>
                                            @endif
                                        @endif

                                        @error($namaKolomEdit)
                                            <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex justify-end gap-2">
                                <button
                                    type="button"
                                    @click="batalkanEdit()"
                                    class="min-h-[40px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] transition-colors"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="min-h-[40px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] transition-colors"
                                >
                                    Simpan Koreksi
                                </button>
                            </div>
                        </form>
                        </template>
                    @endif
                </div>
            @endif

            <!-- Anggota Kelompok jika ada -->
            @if($pengajuan->anggotaKelompok->count() > 0)
                <div class="space-y-3 pt-3 border-t border-[#C9C5BE]/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Anggota Kelompok ({{ $pengajuan->anggotaKelompok->count() }} Orang)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
                        @foreach($pengajuan->anggotaKelompok as $ang)
                            <div class="p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/30">
                                <div class="flex items-center justify-between">
                                    <strong class="text-[#191919]">{{ $ang->nama }}</strong>
                                    @if($ang->is_ketua)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#BB080B] text-white">Ketua</span>
                                    @endif
                                </div>
                                <span class="text-neutral-500 font-mono block mt-1">NIM: {{ $ang->nim }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- ================= SEKSI PENERIMA SURAT (Yth.) ================= -->
        @php
            $kodePenerima = $layanan->kode ?? null;
            $layananBerYth = $layananBerYth ?? in_array($kodePenerima, ['05_data_penelitian', '05_kunjungan_industri', '06', '07', '08', '05_izin_penelitian_dosen', '05_izin_pengabdian_dosen', '05_peminjaman_gedung'], true);
            $namaPimpinanSaatIni = old('nama_pimpinan_tujuan', $formData['nama_pimpinan_tujuan'] ?? $formData['pejabat_tujuan_nama'] ?? null);
            $jabatanPimpinanSaatIni = old('jabatan_pimpinan_tujuan', $formData['jabatan_pimpinan_tujuan'] ?? $formData['jabatan_tujuan'] ?? $formData['pejabat_tujuan_jabatan'] ?? null);
            $pencantumanSaatIni = old('pencantuman_penerima', $formData['pencantuman_penerima'] ?? (($namaPimpinanSaatIni || $jabatanPimpinanSaatIni) ? 'nama_pejabat' : 'instansi'));
            $penerimaGedungLama = (string) ($formData['penerima_gedung'] ?? '');
            $jenisTujuanGedungSaatIni = old('jenis_tujuan_gedung', $formData['jenis_tujuan_gedung'] ?? (
                ($penerimaGedungLama !== '' && $penerimaGedungLama !== \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT)
                    ? \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                    : \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT
            ));
            $alamatTujuanGedungSaatIni = old('instansi_tujuan_alamat', $formData['instansi_tujuan_alamat'] ?? (
                ($jenisTujuanGedungSaatIni === \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA && $penerimaGedungLama !== '' && $penerimaGedungLama !== \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT)
                    ? $penerimaGedungLama
                    : ''
            ));
            $bisaUbahPenerima = !in_array($pengajuan->status->value, ['Diterbitkan', 'Selesai', 'Ditolak'], true) && Auth::user()?->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::Dekan, \App\Enums\PeranKode::SuperAdmin]);
            $instansiSaatIni = $formData['nama_instansi'] ?? $formData['instansi_tujuan'] ?? $formData['tempat_kunjungan'] ?? '-';
        @endphp
        @if($layananBerYth)
            <div id="seksi-penerima-surat" class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4 scroll-mt-24">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Penerima Surat (Yth.)</h2>
                    <p class="text-xs text-neutral-500">Apakah perlu mencantumkan Nama Pejabat atau Instansi Tujuan?</p>
                </div>

                @if(session('status_penerima'))
                    <x-alert tipe="sukses" :pesan="session('status_penerima')" bisa-ditutup />
                @endif

                @if($errors->hasAny($kunciErrorPenerima) && ! session('buka_edit_isian'))
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1" role="alert">
                        <div class="font-bold">Perhatian:</div>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach(collect($errors->messages())->only($kunciErrorPenerima)->flatten() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($bisaUbahPenerima)
                    <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id) }}" x-data="{ pencantuman: '{{ $pencantumanSaatIni }}' }" class="space-y-4">
                        @csrf
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="pencantuman = 'instansi'" :class="pencantuman === 'instansi' ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'" class="min-h-[40px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors">Instansi Tujuan</button>
                            <button type="button" @click="pencantuman = 'nama_pejabat'" :class="pencantuman === 'nama_pejabat' ? 'bg-[#1B4D89] text-white border-[#1B4D89]' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'" class="min-h-[40px] px-4 py-2 rounded-xl border text-xs font-semibold transition-colors">Nama Pejabat</button>
                        </div>
                        <input type="hidden" name="pencantuman_penerima" x-bind:value="pencantuman">
                        @error('pencantuman_penerima')
                            <p class="text-xs text-[#BB080B]">{{ $message }}</p>
                        @enderror

                        <p class="text-xs text-neutral-600">Instansi tujuan: <strong class="text-[#191919]">{{ $instansiSaatIni }}</strong></p>

                        <div x-show="pencantuman === 'nama_pejabat'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-[#191919] mb-1" for="nama_pimpinan_tujuan">Nama Pimpinan Tujuan</label>
                                <input id="nama_pimpinan_tujuan" type="text" name="nama_pimpinan_tujuan" value="{{ $namaPimpinanSaatIni }}" placeholder="Contoh: Ir. Bambang" class="w-full px-3 py-2 rounded-xl border {{ $errors->has('nama_pimpinan_tujuan') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]" @if($errors->has('nama_pimpinan_tujuan')) aria-invalid="true" @endif>
                                @error('nama_pimpinan_tujuan')
                                    <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#191919] mb-1" for="jabatan_pimpinan_tujuan">Jabatan Tujuan</label>
                                <input id="jabatan_pimpinan_tujuan" type="text" name="jabatan_pimpinan_tujuan" value="{{ $jabatanPimpinanSaatIni }}" list="daftar-jabatan-tujuan" placeholder="Contoh: Kepala Direktorat" class="w-full px-3 py-2 rounded-xl border {{ $errors->has('jabatan_pimpinan_tujuan') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]" @if($errors->has('jabatan_pimpinan_tujuan')) aria-invalid="true" @endif>
                                <datalist id="daftar-jabatan-tujuan">
                                    <option value="Kepala Direktorat"></option>
                                    <option value="Pimpinan"></option>
                                    <option value="Kepala Bagian"></option>
                                    <option value="HRD"></option>
                                </datalist>
                                @error('jabatan_pimpinan_tujuan')
                                    <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if($kodePenerima === '05_peminjaman_gedung' && ($formData['mode_layanan_gedung'] ?? \App\Services\PenerbitanService::MODE_GEDUNG_GABUNGAN) !== \App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA)
                            <div class="space-y-3" x-data="{ jenisTujuan: '{{ addslashes($jenisTujuanGedungSaatIni) }}' }">
                                <div>
                                    <label class="block text-xs font-bold text-[#191919] mb-1" for="jenis_tujuan_gedung">Tujuan Surat (Yth.)</label>
                                    <select
                                        id="jenis_tujuan_gedung"
                                        name="jenis_tujuan_gedung"
                                        x-model="jenisTujuan"
                                        class="w-full px-3 py-2 rounded-xl border {{ $errors->has('jenis_tujuan_gedung') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                    >
                                        <option value="{{ \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT }}">{{ \App\Services\PenerbitanService::PENERIMA_GEDUNG_DEFAULT }}</option>
                                        <option value="{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}">{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}</option>
                                    </select>
                                    @error('jenis_tujuan_gedung')
                                        <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div x-show="jenisTujuan === '{{ \App\Services\PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA }}'" x-cloak>
                                    <label class="block text-xs font-bold text-[#191919] mb-1" for="instansi_tujuan_alamat">Alamat / Instansi Tujuan</label>
                                    <textarea
                                        id="instansi_tujuan_alamat"
                                        name="instansi_tujuan_alamat"
                                        rows="3"
                                        class="w-full px-3 py-2 rounded-xl border {{ $errors->has('instansi_tujuan_alamat') ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} text-xs text-[#191919]"
                                        placeholder="Contoh:&#10;Kepala Bagian Sarana Prasarana&#10;Universitas Teknologi Sumbawa"
                                    >{{ $alamatTujuanGedungSaatIni }}</textarea>
                                    @error('instansi_tujuan_alamat')
                                        <p class="text-xs text-[#BB080B] mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <div class="flex justify-end">
                            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] transition-colors">Simpan Penerima</button>
                        </div>
                    </form>
                @else
                    <p class="text-xs text-neutral-600">Penerima saat ini: <strong class="text-[#191919]">{{ $pencantumanSaatIni === 'nama_pejabat' ? ($jabatanPimpinanSaatIni ?: 'Nama Pejabat') : 'Instansi Tujuan' }}</strong> — {{ $instansiSaatIni }}. Penerima terkunci pada status pengajuan ini.</p>
                @endif
            </div>
        @endif

        <!-- ================= SEKSI 2: PENILAIAN BERKAS PERSYARATAN ================= -->
        @if($persyaratanPemohon->count() > 0)
            @php
                $bisaNilaiBerkas = in_array($pengajuan->status->value, ['Diajukan', 'Dalam Verifikasi'], true)
                    || $sedangDiprosesTurnitin;
            @endphp
            <div id="seksi-penilaian-berkas" class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4 scroll-mt-24">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Penilaian Berkas Persyaratan</h2>
                </div>

                @if(session('status_berkas'))
                    <x-alert tipe="sukses" :pesan="session('status_berkas')" bisa-ditutup />
                @endif

                @if(! empty($riwayatCutiSistem) && is_array($riwayatCutiSistem))
                    <div class="p-4 rounded-xl border border-[#B6DFCA] bg-[#EAF5ED]/60 text-xs space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-[#191919]">Riwayat Cuti Akademik Terverifikasi Sistem</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                {{ $riwayatCutiSistem['status_label'] ?? 'Terverifikasi Otomatis' }}
                            </span>
                        </div>
                        <p class="text-[#403E3B] leading-relaxed">
                            {{ $riwayatCutiSistem['keterangan_ringkas'] ?? '-' }}
                            @if(($riwayatCutiSistem['sisa_kuota'] ?? null) !== null)
                                Sisa kuota cuti: <strong class="text-[#191919] tabular-nums">{{ $riwayatCutiSistem['sisa_kuota'] }} semester</strong>.
                            @endif
                        </p>
                        @if(! empty($riwayatCutiSistem['daftar_riwayat']))
                            <ul class="list-disc list-inside text-[11px] text-[#403E3B] space-y-0.5 pt-1 border-t border-[#B6DFCA]/70">
                                @foreach($riwayatCutiSistem['daftar_riwayat'] as $riwayatItem)
                                    <li>
                                        <strong>{{ $riwayatItem['jenis'] ?? 'Cuti Akademik' }}</strong>
                                        ({{ $riwayatItem['periode'] ?? '-' }}, {{ $riwayatItem['durasi'] ?? 1 }} semester &bull; {{ $riwayatItem['status'] ?? '-' }})
                                        @if(! empty($riwayatItem['nomor_surat']))
                                            &mdash; No. <span class="font-mono font-semibold text-[#191919]">{{ $riwayatItem['nomor_surat'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                @if($errors->has('berkas') || $errors->has('alasan_penggantian'))
                    <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger space-y-1" role="alert">
                        @error('berkas')<p>{{ $message }}</p>@enderror
                        @error('alasan_penggantian')<p>{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="space-y-4">
                    @foreach($persyaratanPemohon as $syarat)
                        @php
                            $statusItem = $statusPersyaratan[$syarat->id] ?? null;
                            $berkasItem = $berkasAktif[$syarat->id] ?? null;
                            $berkasVersiSlot = ($berkasPerSlot[$syarat->id] ?? collect());
                            $ringkasVersiSlot = \App\Services\BerkasService::ringkasDuaVersiSlot($berkasVersiSlot, $berkasItem);
                            $currentStatus = $statusItem?->status?->value ?? 'Menunggu';
                            $badgeStatus = $currentStatus === 'Ditolak' ? 'perlu_revisi' : $currentStatus;
                            $adaRevisiPemohon = $ringkasVersiSlot['aktif'] !== null && $ringkasVersiSlot['sebelumnya'] !== null;
                        @endphp
                        <div class="p-4 rounded-xl border border-slate-warm bg-surface flex flex-col md:flex-row md:items-start justify-between gap-4">
                            <div class="space-y-2 flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="text-xs text-carbon">{{ $syarat->nama_persyaratan }}</strong>
                                    @if($syarat->wajib)
                                        <span class="rounded-sm border border-slate-warm bg-chalk px-1.5 py-0.5 text-xs font-semibold text-carbon-body">Wajib</span>
                                    @endif
                                    <x-badge :status="$badgeStatus" ukuran="sm" />
                                </div>

                                <x-daftar-versi-berkas-penilaian
                                    :berkas-aktif="$berkasItem"
                                    :berkas-versi="$berkasVersiSlot"
                                />

                                @if($statusItem && $statusItem->catatan_revisi)
                                    <div class="rounded-md border border-status-warning-border bg-status-warning-bg p-3 text-xs text-status-warning">
                                        <strong>Catatan Revisi:</strong> {{ $statusItem->catatan_revisi }}
                                    </div>
                                @endif
                            </div>

                            <!-- Tombol Penilaian & Ganti Berkas Admin -->
                            @php
                                $slotBolehDiganti = ($slotBolehDigantiAdmin[$syarat->id] ?? false);
                                $acceptFormatSlot = collect(explode(',', (string) $syarat->format_diizinkan))
                                    ->map(fn (string $ext): string => '.'.ltrim(strtolower(trim($ext)), '.'))
                                    ->filter(fn (string $ext): bool => $ext !== '.')
                                    ->implode(',');
                            @endphp
                            @if($bisaNilaiBerkas || $slotBolehDiganti)
                                <div class="flex flex-wrap items-center gap-2 shrink-0 pt-2 md:pt-0">
                                    @if($slotBolehDiganti)
                                        <div x-data="{ bukaModalGanti: false }" @keydown.escape.window="bukaModalGanti = false">
                                            <button
                                                type="button"
                                                @click="bukaModalGanti = true"
                                                class="min-h-[44px] px-3.5 py-2 rounded-xl border border-status-info bg-surface text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                                            >
                                                Ganti Berkas
                                            </button>

                                            <div
                                                x-show="bukaModalGanti"
                                                x-cloak
                                                role="dialog"
                                                aria-modal="true"
                                                @click.self="bukaModalGanti = false"
                                                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60"
                                            >
                                                <div class="bg-surface rounded-2xl border border-slate-warm p-6 max-w-md w-full shadow-lg space-y-4">
                                                    <div class="space-y-1">
                                                        <h3 class="text-sm font-bold text-carbon">Ganti Berkas Persyaratan</h3>
                                                        <p class="text-xs text-carbon-muted">
                                                            Slot: <strong class="text-carbon">{{ $syarat->nama_persyaratan }}</strong>. Format {{ strtoupper((string) $syarat->format_diizinkan) }}, maksimal {{ $syarat->ukuran_maks_mb }} MB.
                                                        </p>
                                                    </div>

                                                    <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.ganti-berkas', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]) }}" enctype="multipart/form-data" class="space-y-4">
                                                        @csrf
                                                        <div class="space-y-1.5">
                                                            <label class="block text-xs font-semibold text-carbon">
                                                                Berkas Pengganti <span class="text-status-danger">*</span>
                                                            </label>
                                                            <input
                                                                type="file"
                                                                name="berkas"
                                                                required
                                                                @if($acceptFormatSlot !== '') accept="{{ $acceptFormatSlot }}" @endif
                                                                class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon file:mr-3 file:rounded-lg file:border-0 file:bg-carrara file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-carbon hover:file:bg-chalk"
                                                            >
                                                        </div>

                                                        <div class="space-y-1.5">
                                                            <label class="block text-xs font-semibold text-carbon">
                                                                Alasan Penggantian (Opsional)
                                                            </label>
                                                            <textarea
                                                                name="alasan_penggantian"
                                                                rows="2"
                                                                maxlength="500"
                                                                placeholder="Contoh: Pemohon mengirimkan pindaian perbaikan melalui loket Tata Usaha..."
                                                                class="w-full p-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                                                            ></textarea>
                                                        </div>

                                                        <div class="flex items-center justify-end gap-2">
                                                            <button type="button" @click="bukaModalGanti = false" class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-slate-warm text-carbon-body font-semibold hover:bg-carrara transition-colors">
                                                                Batal
                                                            </button>
                                                            <button type="submit" class="min-h-[44px] px-4 py-2 text-xs rounded-xl bg-milano text-white font-semibold hover:bg-milano-hover transition-colors">
                                                                Simpan Berkas Baru
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if($bisaNilaiBerkas)
                                    <div x-data="{ bukaModal: false }">
                                        <button 
                                            type="button" 
                                            @click="bukaModal = true"
                                            class="min-h-[40px] px-3.5 py-1.5 rounded-xl text-xs font-semibold {{ $currentStatus === 'Ditolak' ? 'bg-[#945B00] text-white' : 'border border-[#945B00] text-[#945B00] hover:bg-amber-50' }} transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]"
                                        >
                                            Revisi Berkas
                                        </button>

                                        <div 
                                            x-show="bukaModal" 
                                            x-cloak 
                                            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs"
                                        >
                                            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                                <h3 class="text-sm font-bold text-[#191919]">Catatan Revisi Berkas</h3>
                                                <p class="text-xs text-neutral-500">Jelaskan bagian yang perlu diperbaiki pemohon pada berkas {{ $syarat->nama_persyaratan }}:</p>
                                                
                                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]) }}" class="space-y-4">
                                                    @csrf
                                                    <input type="hidden" name="status" value="Ditolak">
                                                    <textarea 
                                                        name="catatan_revisi" 
                                                        rows="3" 
                                                        required 
                                                        minlength="5"
                                                        placeholder="Contoh: Pindaian dokumen buram dan tidak terbaca, silakan unggah ulang scan warna..." 
                                                        class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]"
                                                    >{{ $statusItem?->catatan_revisi ?? '' }}</textarea>

                                                    <div class="flex items-center justify-end gap-2">
                                                        <button type="button" @click="bukaModal = false" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]">
                                                            Batal
                                                        </button>
                                                        <button type="submit" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl bg-[#945B00] text-white font-semibold hover:bg-[#7A4B00] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#945B00]">
                                                            Simpan Catatan Revisi
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    @if($currentStatus === 'Ditolak')
                                        <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="Menunggu">
                                            <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors">
                                                Batalkan Tanda
                                            </button>
                                        </form>
                                    @endif
                                    @endif
                                </div>
                            @else
                                <div class="shrink-0 pt-2 md:pt-0 text-[11px] font-semibold text-neutral-500">
                                    Penilaian Terkunci
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($isYudisium && $pendaftaranYudisium)
            @php
                $bolehInputKelulusan = ! in_array($pengajuan->status->value, ['Diterbitkan', 'Selesai', 'Ditolak'], true)
                    && auth()->user()?->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::Dekan, \App\Enums\PeranKode::SuperAdmin]);
                $statusPaTeks = $pendaftaranYudisium->status_pa ?? 'Menunggu';
                $statusKaprodiTeks = $pendaftaranYudisium->status_kaprodi ?? 'Menunggu';
                $siapTerbitSkl = $statusPaTeks === 'Disetujui' && $statusKaprodiTeks === 'Disetujui';
                $kelasBadgePa = match ($statusPaTeks) {
                    'Disetujui' => 'bg-status-success-bg text-status-success border-status-success-border',
                    'Revisi', 'Ditolak' => 'bg-status-danger-bg text-status-danger border-status-danger-border',
                    default => 'bg-status-warning-bg text-status-warning border-status-warning-border',
                };
                $kelasBadgeKaprodi = match ($statusKaprodiTeks) {
                    'Disetujui' => 'bg-status-success-bg text-status-success border-status-success-border',
                    'Revisi', 'Ditolak' => 'bg-status-danger-bg text-status-danger border-status-danger-border',
                    default => 'bg-status-warning-bg text-status-warning border-status-warning-border',
                };
                $daftarErrorYudisium = collect(['ipk', 'total_sks', 'tanggal_lulus', 'dosen_pa', 'kaprodi', 'yudisium', 'alasan_pengembalian', 'status', 'tahap'])
                    ->flatMap(fn (string $kunci) => $errors->get($kunci))
                    ->values();
                $sksTaYudisium = \App\Models\PendaftaranYudisium::SKS_TUGAS_AKHIR;
                $ipkRiilAngkaYudisium = $pendaftaranYudisium->ipk_riil !== null ? (float) $pendaftaranYudisium->ipk_riil : null;
                $sksRiilAngkaYudisium = $pendaftaranYudisium->sks_riil !== null ? (int) $pendaftaranYudisium->sks_riil : null;
                $nilaiTaAngkaYudisium = \App\Models\PendaftaranYudisium::konversiNilaiTaAngka($pendaftaranYudisium->nilai_ta);
                $sksAwalDefaultYudisium = $pendaftaranYudisium->total_sks_lulus ?? $sksRiilAngkaYudisium;
                $sksAwalYudisium = old('total_sks', $sksAwalDefaultYudisium);
                $estimasiIpkYudisium = $pendaftaranYudisium->estimasiIpkKumulatif(
                    is_numeric($sksAwalYudisium) ? (int) $sksAwalYudisium : null
                );
                $estimasiIpkFormat = $estimasiIpkYudisium !== null ? number_format($estimasiIpkYudisium, 2, '.', '') : null;
                $ipkAwalYudisium = old(
                    'ipk',
                    $pendaftaranYudisium->ipk_kumulatif !== null
                        ? number_format((float) $pendaftaranYudisium->ipk_kumulatif, 2, '.', '')
                        : ($estimasiIpkFormat ?? '')
                );
                $tanggalLulusAwalYudisium = old('tanggal_lulus', $pendaftaranYudisium->tanggal_lulus?->format('Y-m-d') ?? '');
                $urlPratinjauDasarSkl = route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id);
                $queryPratinjauAwalSkl = array_filter([
                    'ipk' => $ipkAwalYudisium !== '' ? $ipkAwalYudisium : null,
                    'tanggal_lulus' => $tanggalLulusAwalYudisium !== '' ? $tanggalLulusAwalYudisium : null,
                ], fn ($val) => $val !== null && $val !== '');
                $urlPratinjauAwalSkl = ! empty($queryPratinjauAwalSkl)
                    ? $urlPratinjauDasarSkl.'?'.http_build_query($queryPratinjauAwalSkl)
                    : $urlPratinjauDasarSkl;
            @endphp
            <div
                id="seksi-yudisium"
                class="bg-surface p-5 sm:p-6 rounded-2xl {{ ! $kelulusanYudisiumLengkap ? 'border-2 border-status-info' : 'border border-slate-warm' }} shadow-xs space-y-4 scroll-mt-24"
                x-data="{
                    ipk: @js((string) $ipkAwalYudisium),
                    totalSks: @js((string) ($sksAwalYudisium ?? '')),
                    tanggalLulus: @js((string) $tanggalLulusAwalYudisium),
                    ipkRiil: @js($ipkRiilAngkaYudisium),
                    sksRiil: @js($sksRiilAngkaYudisium),
                    nilaiTa: @js($nilaiTaAngkaYudisium),
                    sksTa: @js($sksTaYudisium),
                    ipkDiubahManual: @js($pendaftaranYudisium->ipk_kumulatif !== null || old('ipk') !== null),
                    siapTerbitSkl: @js($siapTerbitSkl),
                    bukaKonfirmasiTerbitkanSkl: false,
                    sedangMengirim: false,
                    urlPratinjauDasar: @js($urlPratinjauDasarSkl),
                    totalSksEfektif() {
                        const angka = parseInt(this.totalSks, 10);
                        if (!Number.isNaN(angka) && angka > this.sksTa) {
                            return angka;
                        }
                        return (this.sksRiil !== null && Number(this.sksRiil) > this.sksTa) ? Number(this.sksRiil) : null;
                    },
                    ipkRumus() {
                        if (this.ipkRiil === null) {
                            return null;
                        }
                        return Math.min(4, Math.max(2, Number(this.ipkRiil))).toFixed(2);
                    },
                    urlPratinjauLive() {
                        const params = new URLSearchParams();
                        const ipkBersih = String(this.ipk ?? '').trim();
                        const tglBersih = String(this.tanggalLulus ?? '').trim();
                        if (ipkBersih !== '') {
                            params.set('ipk', ipkBersih);
                        }
                        if (tglBersih !== '') {
                            params.set('tanggal_lulus', tglBersih);
                        }
                        const qs = params.toString();
                        return qs ? `${this.urlPratinjauDasar}?${qs}` : this.urlPratinjauDasar;
                    },
                    formatTanggalRingkas() {
                        const tgl = String(this.tanggalLulus ?? '').trim();
                        const cocok = /^(\d{4})-(\d{2})-(\d{2})$/.exec(tgl);
                        if (!cocok) {
                            return 'Belum diisi';
                        }
                        const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                        const idx = parseInt(cocok[2], 10) - 1;
                        return `${parseInt(cocok[3], 10)} ${bulan[idx] ?? cocok[2]} ${cocok[1]}`;
                    },
                    kirimPerubahanKePanelLain() {
                        window.dispatchEvent(new CustomEvent('yudisium-skl-ubah', {
                            detail: {
                                ipk: this.ipk,
                                totalSks: this.totalSks,
                                tanggalLulus: this.tanggalLulus,
                                urlPratinjau: this.urlPratinjauLive(),
                            },
                        }));
                    },
                    ubahSks() {
                        this.kirimPerubahanKePanelLain();
                    },
                    pakaiRumusIpk() {
                        const estimasi = this.ipkRumus();
                        if (estimasi !== null) {
                            this.ipk = estimasi;
                            this.ipkDiubahManual = false;
                            this.kirimPerubahanKePanelLain();
                        }
                    },
                    bukaModalTerbitkanSkl() {
                        if (!this.siapTerbitSkl || !this.$refs.formKelulusan) {
                            return;
                        }
                        if (!this.$refs.formKelulusan.checkValidity()) {
                            document.getElementById('seksi-yudisium')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            this.$refs.formKelulusan.reportValidity();
                            return;
                        }
                        this.bukaKonfirmasiTerbitkanSkl = true;
                    },
                    kirimKelulusan(aksi) {
                        if (!this.$refs.formKelulusan || this.sedangMengirim) {
                            return;
                        }
                        if (!this.$refs.formKelulusan.reportValidity()) {
                            return;
                        }
                        this.sedangMengirim = true;
                        this.$refs.inputAksiYudisium.value = aksi;
                        this.$refs.formKelulusan.submit();
                    }
                }"
                x-init="kirimPerubahanKePanelLain()"
                @buka-terbitkan-skl.window="bukaModalTerbitkanSkl()"
                @keydown.escape.window="bukaKonfirmasiTerbitkanSkl = false"
            >
                <div class="border-b border-slate-subtle pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-carbon">Data Yudisium &amp; Kelulusan (SKL)</h2>
                        <p class="text-xs text-carbon-muted mt-0.5">Lengkapi data kelulusan akhir, cek pratinjau SKL, lalu setujui dan terbitkan SKL resmi.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $kelasBadgePa }}">
                            PA: {{ $statusPaTeks }}
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $kelasBadgeKaprodi }}">
                            Kaprodi: {{ $statusKaprodiTeks }}
                        </span>
                    </div>
                </div>

                @if(session('status_yudisium'))
                    <x-alert tipe="sukses" :pesan="session('status_yudisium')" bisa-ditutup />
                @endif

                @if($daftarErrorYudisium->isNotEmpty())
                    <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger space-y-1" role="alert">
                        <div class="font-bold">Data kelulusan belum dapat diproses:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($daftarErrorYudisium as $errYudisium)
                                <li>{{ $errYudisium }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">IPK Riil (Transkrip PA)</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ $pendaftaranYudisium->ipk_riil !== null ? number_format((float) $pendaftaranYudisium->ipk_riil, 2, '.', '') : '-' }}</dd>
                        <dd class="mt-0.5 text-xs text-carbon-muted">Sudah termasuk nilai Tugas Akhir</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">SKS Riil (Transkrip PA)</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ $pendaftaranYudisium->sks_riil ?? '-' }}</dd>
                        <dd class="mt-0.5 text-xs text-carbon-muted">Minimal 144 SKS (sudah termasuk TA)</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Nilai Tugas Akhir</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ \App\Models\PendaftaranYudisium::labelNilaiTa($pendaftaranYudisium->nilai_ta) }}</dd>
                        <dd class="mt-0.5 text-xs text-carbon-muted">Rasio nilai mutu resmi (minimal B)</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Ukuran Toga</dt>
                        <dd class="mt-1 text-sm font-bold text-carbon">{{ $pendaftaranYudisium->ukuran_toga ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2 p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Judul Skripsi (ID)</dt>
                        <dd class="mt-1 font-semibold text-carbon leading-relaxed">{{ $pendaftaranYudisium->judul_skripsi_id ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2 p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Judul Skripsi (EN)</dt>
                        <dd class="mt-1 font-medium text-carbon leading-relaxed">{{ filled($pendaftaranYudisium->judul_skripsi_en) ? $pendaftaranYudisium->judul_skripsi_en : '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Dosen Pembimbing</dt>
                        <dd class="mt-1 font-semibold text-carbon">{{ $pendaftaranYudisium->pembimbing_nama ?? '-' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Dosen Penguji 1</dt>
                        <dd class="mt-1 font-semibold text-carbon">{{ $pendaftaranYudisium->penguji_1_nama ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2 p-3.5 rounded-xl bg-carrara/50 border border-slate-warm">
                        <dt class="font-semibold text-carbon-muted">Dosen Penguji 2</dt>
                        <dd class="mt-1 font-semibold text-carbon">{{ $pendaftaranYudisium->penguji_2_nama ?? '-' }}</dd>
                    </div>
                    @if(filled($pendaftaranYudisium->catatan_kaprodi))
                        <div class="sm:col-span-2 lg:col-span-4 p-3.5 rounded-xl bg-status-info-bg/70 border border-status-info-border">
                            <dt class="font-semibold text-status-info">Keterangan Hasil Pemeriksaan Kaprodi</dt>
                            <dd class="mt-1 text-carbon leading-relaxed">{{ $pendaftaranYudisium->catatan_kaprodi }}</dd>
                        </div>
                    @endif
                </dl>

                @if($bolehInputKelulusan)
                    <form
                        id="form-kelulusan-yudisium"
                        x-ref="formKelulusan"
                        method="POST"
                        action="{{ route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id) }}"
                        class="pt-4 border-t border-slate-subtle space-y-4"
                    >
                        @csrf
                        <input type="hidden" name="aksi" x-ref="inputAksiYudisium" value="simpan">

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label for="yudisium_ipk" class="block text-xs font-bold text-carbon">
                                    IPK Kumulatif <span class="text-milano" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="yudisium_ipk"
                                    type="text"
                                    name="ipk"
                                    inputmode="decimal"
                                    required
                                    x-model="ipk"
                                    @input="ipkDiubahManual = true; kirimPerubahanKePanelLain()"
                                    value="{{ $ipkAwalYudisium }}"
                                    placeholder="Contoh: 3.75"
                                    @if($errors->has('ipk')) aria-invalid="true" @endif
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border {{ $errors->has('ipk') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} text-sm text-carbon tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                                >
                                @error('ipk')
                                    <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="space-y-1.5">
                                <label for="yudisium_total_sks" class="block text-xs font-bold text-carbon">
                                    Total SKS Lulus <span class="text-milano" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="yudisium_total_sks"
                                    type="number"
                                    name="total_sks"
                                    min="144"
                                    step="1"
                                    required
                                    x-model="totalSks"
                                    @input="ubahSks()"
                                    value="{{ $sksAwalYudisium }}"
                                    placeholder="Minimal 144"
                                    @if($errors->has('total_sks')) aria-invalid="true" @endif
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border {{ $errors->has('total_sks') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} text-sm text-carbon tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                                >
                                @error('total_sks')
                                    <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="space-y-1.5">
                                <label for="yudisium_tanggal_lulus" class="block text-xs font-bold text-carbon">
                                    Tanggal Lulus <span class="text-milano" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="yudisium_tanggal_lulus"
                                    type="date"
                                    name="tanggal_lulus"
                                    required
                                    x-model="tanggalLulus"
                                    @input="kirimPerubahanKePanelLain()"
                                    @change="kirimPerubahanKePanelLain()"
                                    value="{{ $tanggalLulusAwalYudisium }}"
                                    @if($errors->has('tanggal_lulus')) aria-invalid="true" @endif
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border {{ $errors->has('tanggal_lulus') ? 'border-status-danger bg-status-danger-bg/20' : 'border-slate-warm bg-surface' }} text-sm text-carbon tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                                >
                                @error('tanggal_lulus')
                                    <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Pratinjau Ringkas Isian SKL -->
                        <div class="p-3.5 rounded-xl bg-carrara/60 border border-slate-warm flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div class="space-y-0.5">
                                <span class="font-bold uppercase tracking-wider text-carbon-muted block">Pratinjau Isian SKL Akhir</span>
                                <p class="text-carbon-body tabular-nums">
                                    IPK: <strong class="text-carbon" x-text="String(ipk ?? '').trim() !== '' ? ipk : 'Diisi Admin Fakultas'">{{ $ipkAwalYudisium !== '' ? $ipkAwalYudisium : 'Diisi Admin Fakultas' }}</strong>
                                    &bull; Total SKS: <strong class="text-carbon" x-text="String(totalSks ?? '').trim() !== '' ? totalSks : '-'">{{ $sksAwalYudisium ?: '-' }}</strong>
                                    &bull; Tanggal Lulus: <strong class="text-carbon" x-text="formatTanggalRingkas()">{{ $pendaftaranYudisium->tanggal_lulus?->format('d/m/Y') ?? 'Belum diisi' }}</strong>
                                </p>
                            </div>
                            <a
                                href="{{ $urlPratinjauAwalSkl }}"
                                :href="urlPratinjauLive()"
                                target="_blank"
                                class="min-h-[44px] px-4 py-2 rounded-xl border border-status-info bg-surface text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors inline-flex items-center justify-center gap-1.5 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Pratinjau PDF SKL</span>
                            </a>
                        </div>

                        @if(! $siapTerbitSkl)
                            <div class="p-3 rounded-xl bg-status-warning-bg border border-status-warning-border text-xs text-status-warning">
                                @if($statusPaTeks !== 'Disetujui')
                                    Menunggu persetujuan <strong>Dosen PA</strong> sebelum data kelulusan dapat disimpan dan SKL diterbitkan.
                                @else
                                    Menunggu persetujuan <strong>Ketua Program Studi</strong> sebelum SKL resmi dapat diterbitkan.
                                @endif
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            <button
                                type="submit"
                                :disabled="sedangMengirim"
                                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-status-info bg-surface text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Simpan Data Kelulusan
                            </button>

                            @if(! $pengajuan->dokumenSah)
                                <button
                                    type="button"
                                    @click="bukaModalTerbitkanSkl()"
                                    @disabled(! $siapTerbitSkl)
                                    :disabled="!siapTerbitSkl || sedangMengirim"
                                    class="min-h-[44px] px-5 py-2.5 rounded-xl bg-status-success text-white text-xs font-semibold hover:bg-status-success/90 transition-colors inline-flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Setujui &amp; Terbitkan SKL</span>
                                </button>
                            @endif
                        </div>

                        @if(! $pengajuan->dokumenSah)
                            <div
                                x-show="bukaKonfirmasiTerbitkanSkl"
                                x-cloak
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="judul-modal-terbitkan-skl"
                                @click.self="bukaKonfirmasiTerbitkanSkl = false"
                                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-2xs"
                            >
                                <div class="bg-surface rounded-2xl border border-slate-warm p-6 max-w-md w-full shadow-lg space-y-4">
                                    <h3 id="judul-modal-terbitkan-skl" class="text-sm font-bold text-carbon">
                                        Konfirmasi Persetujuan &amp; Penerbitan SKL
                                    </h3>
                                    <p class="text-xs text-carbon-body leading-relaxed">
                                        Data kelulusan akan disimpan, seluruh berkas persyaratan ditandai <strong>Sesuai</strong>, dan Surat Keterangan Lulus (SKL) resmi bertanda tangan digital QR Code akan langsung diterbitkan ke mahasiswa.
                                    </p>
                                    @if(! empty($infoPembayaran) && ($infoPembayaran['status'] ?? '') !== 'lunas' && ($infoPembayaran['nominal'] ?? 0) > 0)
                                        <div class="p-3 rounded-xl bg-status-success-bg border border-status-success-border text-xs text-status-success">
                                            Dana pembayaran {{ $infoPembayaran['sumber_dana'] }} sebesar <strong class="tabular-nums">Rp {{ number_format((int) $infoPembayaran['nominal'], 0, ',', '.') }}</strong> akan otomatis tercatat lunas beserta penerbitan Kwitansi Resmi ber-QR.
                                        </div>
                                    @endif
                                    <dl class="p-3.5 rounded-xl bg-carrara/60 border border-slate-warm grid grid-cols-3 gap-2 text-xs">
                                        <div>
                                            <dt class="text-carbon-muted">IPK Kumulatif</dt>
                                            <dd class="font-bold text-carbon tabular-nums mt-0.5" x-text="ipk || '-'"></dd>
                                        </div>
                                        <div>
                                            <dt class="text-carbon-muted">Total SKS</dt>
                                            <dd class="font-bold text-carbon tabular-nums mt-0.5" x-text="totalSks || '-'"></dd>
                                        </div>
                                        <div>
                                            <dt class="text-carbon-muted">Tanggal Lulus</dt>
                                            <dd class="font-bold text-carbon mt-0.5" x-text="formatTanggalRingkas()"></dd>
                                        </div>
                                    </dl>
                                    <div class="flex items-center justify-end gap-2 pt-2">
                                        <button
                                            type="button"
                                            @click="bukaKonfirmasiTerbitkanSkl = false"
                                            class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-slate-warm text-carbon-body font-semibold hover:bg-carrara transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="button"
                                            @click="kirimKelulusan('terbitkan')"
                                            :disabled="sedangMengirim"
                                            class="min-h-[44px] px-5 py-2 text-xs rounded-xl bg-status-success text-white font-semibold hover:bg-status-success/90 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            <span x-text="sedangMengirim ? 'Menerbitkan...' : 'Ya, Setujui & Terbitkan SKL'">Ya, Setujui &amp; Terbitkan SKL</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </form>

                    @if($siapTerbitSkl && ! $pengajuan->dokumenSah)
                        <div
                            x-data="{ bukaModalKembalikanKaprodi: @js($errors->has('alasan_pengembalian')) }"
                            @keydown.escape.window="bukaModalKembalikanKaprodi = false"
                            class="pt-3 border-t border-slate-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        >
                            <p class="text-xs text-carbon-muted leading-relaxed">
                                Menemukan kekeliruan IPK Riil, SKS Riil, atau Nilai TA? Kembalikan ke Ketua Program Studi untuk diperbaiki atau diteruskan ke Dosen PA (SPY lama otomatis dibatalkan).
                            </p>
                            <button
                                type="button"
                                @click="bukaModalKembalikanKaprodi = true"
                                class="min-h-[44px] px-4 py-2 rounded-xl border border-status-warning bg-status-warning-bg text-status-warning text-xs font-semibold hover:bg-status-warning-border/40 transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-warning"
                            >
                                Kembalikan ke Kaprodi
                            </button>

                            <div
                                x-show="bukaModalKembalikanKaprodi"
                                x-cloak
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="judul-modal-kembalikan-kaprodi"
                                @click.self="bukaModalKembalikanKaprodi = false"
                                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60"
                            >
                                <div class="bg-surface rounded-2xl border border-slate-warm p-6 max-w-md w-full shadow-lg space-y-4">
                                    <div class="space-y-1">
                                        <h3 id="judul-modal-kembalikan-kaprodi" class="text-sm font-bold text-carbon">
                                            Kembalikan Yudisium ke Ketua Program Studi
                                        </h3>
                                        <p class="text-xs text-carbon-body leading-relaxed">
                                            Surat Persetujuan Yudisium (SPY) yang telah terbit akan <strong>dibatalkan otomatis</strong> (QR lama menjadi tidak sah). Kaprodi dapat mengoreksi nilai langsung lalu menerbitkan ulang SPY, atau mengembalikan ke Dosen PA / Mahasiswa.
                                        </p>
                                    </div>

                                    <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.yudisium-kembalikan-kaprodi', $pengajuan->id) }}" class="space-y-4">
                                        @csrf
                                        <div class="space-y-1.5">
                                            <label for="alasan_pengembalian_kaprodi" class="block text-xs font-semibold text-carbon">
                                                Alasan Pengembalian <span class="text-status-danger">*</span>
                                            </label>
                                            <textarea
                                                id="alasan_pengembalian_kaprodi"
                                                name="alasan_pengembalian"
                                                rows="3"
                                                required
                                                minlength="5"
                                                maxlength="1000"
                                                placeholder="Contoh: IPK Riil pada transkrip seharusnya 3.68, sedangkan pada SPY tercatat 3.55."
                                                class="w-full p-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-warning"
                                            >{{ old('alasan_pengembalian') }}</textarea>
                                            @error('alasan_pengembalian')
                                                <p class="text-xs font-medium text-status-danger">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                @click="bukaModalKembalikanKaprodi = false"
                                                class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-slate-warm text-carbon-body font-semibold hover:bg-carrara transition-colors"
                                            >
                                                Batal
                                            </button>
                                            <button
                                                type="submit"
                                                class="min-h-[44px] px-4 py-2 text-xs rounded-xl bg-status-warning text-white font-semibold hover:bg-status-warning/90 transition-colors"
                                            >
                                                Ya, Kembalikan ke Kaprodi
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                @elseif($kelulusanYudisiumLengkap)
                    <dl class="pt-2 border-t border-slate-subtle grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-status-success-bg/60 border border-status-success-border">
                            <dt class="font-semibold text-status-success">IPK Kumulatif</dt>
                            <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ $pendaftaranYudisium->ipk_kumulatif }}</dd>
                        </div>
                        <div class="p-3.5 rounded-xl bg-status-success-bg/60 border border-status-success-border">
                            <dt class="font-semibold text-status-success">Total SKS Lulus</dt>
                            <dd class="mt-1 text-sm font-bold text-carbon tabular-nums">{{ $pendaftaranYudisium->total_sks_lulus }}</dd>
                        </div>
                        <div class="p-3.5 rounded-xl bg-status-success-bg/60 border border-status-success-border">
                            <dt class="font-semibold text-status-success">Tanggal Lulus</dt>
                            <dd class="mt-1 text-sm font-bold text-carbon">{{ $pendaftaranYudisium->tanggal_lulus?->format('d/m/Y') ?? '-' }}</dd>
                        </div>
                    </dl>
                @endif
            </div>
        @endif

        @if($isTurnitin)
            @php
                $hasilTurnitin = $pengajuan->snapshot_data['hasil_turnitin'] ?? null;
                $laporanAktifAdmin = $laporanTurnitinAktif ?? null;
                $riwayatLaporanAdmin = $riwayatLaporanTurnitin ?? collect();
                $batasLaporanMb = (int) ($ukuranMaksLaporanTurnitinMb ?? \App\Enums\KelasBerkas::Admin->ukuranMaksMb());
                $kunciErrorTurnitin = ['turnitin', 'persentase_similaritas', 'tanggal_pemeriksaan', 'laporan_turnitin', 'alasan_koreksi', 'catatan'];
                $adaBerkasDitandaiRevisiTurnitin = $persyaratanPemohon->contains(
                    fn ($syarat) => ($statusPersyaratan[$syarat->id]?->status ?? null) === \App\Enums\StatusPersyaratan::Ditolak
                );
                $tanggalUjiDefault = now()->format('Y-m-d');
                if (! empty($hasilTurnitin['tanggal_pemeriksaan'])) {
                    try {
                        $tanggalUjiDefault = \Carbon\Carbon::createFromFormat('d/m/Y', (string) $hasilTurnitin['tanggal_pemeriksaan'])->format('Y-m-d');
                    } catch (\Throwable) {
                        try {
                            $tanggalUjiDefault = \Carbon\Carbon::parse((string) $hasilTurnitin['tanggal_pemeriksaan'])->format('Y-m-d');
                        } catch (\Throwable) {
                            $tanggalUjiDefault = now()->format('Y-m-d');
                        }
                    }
                }
            @endphp
            <div id="seksi-turnitin" class="bg-white p-6 rounded-2xl {{ $sedangDiprosesTurnitin ? 'border-2 border-[#1B4D89]' : 'border border-[#C9C5BE]' }} shadow-xs space-y-4 scroll-mt-24">
                <div class="border-b border-[#C9C5BE]/60 pb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[#191919]">Hasil Uji Kemiripan (Turnitin)</h2>
                    @if($hasilTurnitin)
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ ($hasilTurnitin['status_kelolosan'] ?? 'LOLOS') === 'LOLOS' ? 'bg-[#EBF7EE] text-[#1E7E34] border border-[#28A745]' : 'bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]' }}">
                            {{ $hasilTurnitin['status_kelolosan'] ?? 'LOLOS' }} ({{ \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? 0 }}%)
                        </span>
                    @endif
                </div>

                @if(session('status_turnitin'))
                    <x-alert tipe="sukses" :pesan="session('status_turnitin')" bisa-ditutup />
                @endif

                @if($errors->hasAny($kunciErrorTurnitin))
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1" role="alert">
                        <div class="font-bold">Hasil Turnitin belum dapat disimpan:</div>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach(collect($errors->messages())->only($kunciErrorTurnitin)->flatten() as $errTurnitin)
                                <li>{{ $errTurnitin }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(! $sedangDiprosesTurnitin && ! $sudahSelesaiTurnitin)
                    <p class="text-xs text-neutral-500 italic">
                        Input hasil uji Turnitin dibuka setelah berkas persyaratan disetujui.
                    </p>
                @endif

                @if($hasilTurnitin)
                    <div class="space-y-2">
                        @if(! $sudahSelesaiTurnitin)
                            <p class="text-[11px] font-semibold text-[#945B00]">
                                Arsip hasil sebelum pembatalan dokumen:
                            </p>
                        @endif
                        <div class="p-4 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                            <div>
                                <span class="text-neutral-500 block text-[11px]">Indeks Kesamaan:</span>
                                <span class="text-lg font-bold text-[#191919]">{{ \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? 0 }}%</span>
                            </div>
                            <div>
                                <span class="text-neutral-500 block text-[11px]">Kategori &amp; Rekomendasi:</span>
                                <span class="font-bold text-[#191919]">{{ $hasilTurnitin['kategori'] ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-neutral-500 block text-[11px]">Tanggal Pemeriksaan:</span>
                                <span class="font-medium text-[#191919]">{{ $hasilTurnitin['tanggal_pemeriksaan'] ?? '-' }}</span>
                            </div>
                            <div class="col-span-1 md:col-span-3 text-neutral-700">
                                <strong>Anjuran:</strong> {{ $hasilTurnitin['keterangan_anjuran'] ?? '-' }}
                            </div>
                            @if(!empty($hasilTurnitin['catatan']))
                                <div class="col-span-1 md:col-span-3 text-neutral-600">
                                    <strong>Catatan Tambahan:</strong> {{ $hasilTurnitin['catatan'] }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if($laporanAktifAdmin !== null)
                    <x-laporan-turnitin
                        :laporan-aktif="$laporanAktifAdmin"
                        :riwayat-laporan="$riwayatLaporanAdmin"
                        :tampilkan-riwayat="true"
                    />
                @endif

                @if($sedangDiprosesTurnitin)
                    @if($adaBerkasDitandaiRevisiTurnitin)
                        <div class="p-3.5 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00]">
                            <strong>Penerbitan ditahan:</strong> Masih ada berkas yang ditandai <strong>Revisi Berkas</strong>.
                        </div>
                    @endif

                    @php
                        $ambangBatasTurnitinForm = app(\App\Services\PengaturanService::class)->ambangBatasTurnitin();
                        $nilaiPersenAwalTurnitin = old('persentase_similaritas', \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? '');
                    @endphp
                    <!-- Form 1 Langkah: Simpan Hasil Turnitin & Langsung Terbitkan SKT -->
                    <form
                        x-ref="formTurnitin"
                        x-data="{
                            bukaKonfirmasiTerbit: false,
                            persen: @js((string) $nilaiPersenAwalTurnitin),
                            ambang: @js($ambangBatasTurnitinForm),
                            hasilOtomatis() {
                                if (this.persen === '' || isNaN(Number(this.persen))) {
                                    return null;
                                }
                                const p = parseInt(this.persen, 10);
                                if (p < 0 || p > 100) {
                                    return null;
                                }
                                if (p <= this.ambang) {
                                    return { lolos: true, label: 'LOLOS — Tidak Terindikasi Plagiat' };
                                }
                                if (p < 50) {
                                    return { lolos: false, label: 'TIDAK LOLOS — Revisi Minor' };
                                }
                                if (p <= 74) {
                                    return { lolos: false, label: 'TIDAK LOLOS — Revisi Mayor' };
                                }
                                return { lolos: false, label: 'TIDAK LOLOS — Revisi Total' };
                            }
                        }"
                        method="POST"
                        action="{{ route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id) }}"
                        enctype="multipart/form-data"
                        class="space-y-4 pt-2"
                    >
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-carbon mb-1">
                                    Persentase Kemiripan (Similarity %) <span class="text-milano">*</span>
                                </label>
                                <input
                                    type="number"
                                    name="persentase_similaritas"
                                    x-model="persen"
                                    step="1"
                                    inputmode="numeric"
                                    min="0"
                                    max="100"
                                    required
                                    value="{{ $nilaiPersenAwalTurnitin }}"
                                    placeholder="Contoh: 18"
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon tabular-nums"
                                >
                                <p class="mt-1.5 text-xs text-carbon-muted">
                                    Status kelolosan dihitung otomatis dari persentase (<strong>≤ {{ $ambangBatasTurnitinForm }}% = LOLOS</strong>, <strong>&gt; {{ $ambangBatasTurnitinForm }}% = TIDAK LOLOS</strong>) dan tidak dapat diubah manual.
                                </p>
                                <template x-if="hasilOtomatis()">
                                    <p
                                        class="mt-1.5 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border"
                                        :class="hasilOtomatis().lolos ? 'bg-status-success-bg text-status-success border-status-success-border' : 'bg-status-danger-bg text-status-danger border-status-danger-border'"
                                        x-text="'Hasil Otomatis: ' + hasilOtomatis().label"
                                    ></p>
                                </template>
                                @error('persentase_similaritas')
                                    <p class="text-xs text-status-danger mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#191919] mb-1">
                                    Tanggal Uji Turnitin <span class="text-[#BB080B]">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    name="tanggal_pemeriksaan" 
                                    x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el)"
                                    required
                                    value="{{ old('tanggal_pemeriksaan', $tanggalUjiDefault) }}"
                                    class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                                >
                                @error('tanggal_pemeriksaan')
                                    <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-[#191919]">
                                {{ $laporanAktifAdmin ? 'Ganti Laporan Lengkap Turnitin (Turnitin + Naskah)' : 'Unggah Laporan Lengkap Turnitin (Turnitin + Naskah)' }}
                                (PDF, Maks {{ $batasLaporanMb }} MB)
                                @if(! $laporanAktifAdmin)
                                    <span class="text-[#BB080B]">*</span>
                                @else
                                    <span class="font-normal text-neutral-500">(Opsional)</span>
                                @endif
                            </label>
                            <input 
                                type="file" 
                                name="laporan_turnitin" 
                                accept="application/pdf,.pdf"
                                @required(! $laporanAktifAdmin)
                                class="w-full text-xs text-neutral-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#1B4D89] file:text-white hover:file:bg-[#153D6D]"
                            >
                            @error('laporan_turnitin')
                                <p class="text-[11px] text-[#BB080B]">{{ $message }}</p>
                            @enderror
                        </div>

                        @if($hasilTurnitin)
                            <div>
                                <label class="block text-xs font-bold text-[#BB080B] mb-1">
                                    Alasan Koreksi Persentase Turnitin <span class="text-[#BB080B]">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    name="alasan_koreksi" 
                                    required
                                    value="{{ old('alasan_koreksi') }}"
                                    placeholder="Wajib dicatat untuk jejak audit..."
                                    class="w-full px-3 py-2 rounded-xl border border-red-300 text-xs text-[#191919]"
                                >
                                @error('alasan_koreksi')
                                    <p class="text-[11px] text-[#BB080B] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Catatan Tambahan (Opsional)</label>
                            <input 
                                type="text" 
                                name="catatan" 
                                value="{{ old('catatan', $hasilTurnitin['catatan'] ?? '') }}"
                                placeholder="Catatan khusus untuk lembar hasil..."
                                class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                            >
                        </div>

                        <div class="flex justify-end pt-2">
                            <button
                                type="button"
                                @disabled($adaBerkasDitandaiRevisiTurnitin)
                                @click="if ($refs.formTurnitin.reportValidity()) { bukaKonfirmasiTerbit = true; }"
                                class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-colors inline-flex items-center justify-center gap-1.5 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37] {{ $adaBerkasDitandaiRevisiTurnitin ? 'opacity-50 cursor-not-allowed' : '' }}"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $hasilTurnitin ? 'Koreksi Hasil & Terbitkan Ulang' : 'Simpan Hasil & Terbitkan' }}</span>
                            </button>
                        </div>

                        <div x-show="bukaKonfirmasiTerbit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div @click.away="bukaKonfirmasiTerbit = false" class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Simpan Hasil &amp; Terbitkan</h3>
                                <p class="text-xs text-neutral-600 leading-relaxed">
                                    Hasil Turnitin akan disimpan dan Surat Keterangan resmi langsung diterbitkan ke mahasiswa. Lanjutkan?
                                </p>
                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button type="button" @click="bukaKonfirmasiTerbit = false" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors">
                                        Batal
                                    </button>
                                    <button type="submit" class="min-h-[40px] px-5 py-1.5 text-xs rounded-xl bg-[#1E6B37] text-white font-bold hover:bg-[#16532A] transition-colors">
                                        Ya, Simpan &amp; Terbitkan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                @elseif($sudahSelesaiTurnitin)
                    <p class="text-[11px] text-neutral-500">
                        Hasil Turnitin terkunci karena dokumen resmi telah diterbitkan. Gunakan <strong>Batalkan Dokumen</strong> jika perlu perubahan.
                    </p>
                @endif
            </div>
        @endif

        @if($pengajuan->adalahLayananRemedial())
            @php
                $remedialSvc = app(\App\Services\RemedialService::class);
                $pengesahanRemAdmin = is_array($pengajuan->snapshot_data['pengesahan_remedial'] ?? null) ? $pengajuan->snapshot_data['pengesahan_remedial'] : [];
                $statusRemAdmin = (string) ($pengesahanRemAdmin['status'] ?? 'menunggu_kaprodi');
                $dokRemAdmin = $pengajuan->dokumenFormulirRemedial;
                $userSaatIniRem = Auth::user();
                $bisaSahkanRemAdmin = $userSaatIniRem && $remedialSvc->bolehSahkanKaprodi($userSaatIniRem, $pengajuan)
                    && ! in_array($pengajuan->status->value, ['Draf', 'Dibatalkan', 'Ditolak'], true);
                $bisaCabutRemAdmin = $userSaatIniRem && $remedialSvc->bolehCabutPengesahanKaprodi($userSaatIniRem, $pengajuan);
                $labelRemAdmin = match ($statusRemAdmin) {
                    'disahkan' => ($pengesahanRemAdmin['ttd_kaprodi_mode'] ?? '') === 'atas_nama'
                        ? 'Disahkan a.n. Ketua Program Studi'
                        : 'Disahkan Ketua Program Studi',
                    'dicabut' => 'Pengesahan Kaprodi Dicabut',
                    default => 'Menunggu Pengesahan Kaprodi',
                };
                $kelasRemAdmin = match ($statusRemAdmin) {
                    'disahkan' => 'bg-status-success-bg text-status-success border-status-success-border',
                    'dicabut' => 'bg-status-danger-bg text-status-danger border-status-danger-border',
                    default => 'bg-status-warning-bg text-status-warning border-status-warning-border',
                };
            @endphp
            <div id="seksi-remedial" class="bg-surface p-6 rounded-2xl border border-slate-warm shadow-xs space-y-4 scroll-mt-24">
                <div class="border-b border-slate-subtle pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-carbon">Formulir Pendaftaran Remedial &amp; Pengesahan Kaprodi</h2>
                        <p class="text-xs text-carbon-muted mt-0.5">
                            TTD Mahasiswa terbit otomatis saat pengajuan. Pengesahan Kaprodi dapat diterbitkan langsung oleh Kaprodi atau atas nama Kaprodi oleh Admin, Dekan, maupun Wakil Dekan (Kaprodi tetap berhak mencabutnya).
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border {{ $kelasRemAdmin }}">
                        {{ $labelRemAdmin }}
                    </span>
                </div>

                @if(session('status_remedial'))
                    <x-alert tipe="sukses" :pesan="session('status_remedial')" bisa-ditutup />
                @endif

                @if($errors->hasAny(['remedial', 'alasan_pencabutan']))
                    <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger space-y-1" role="alert">
                        @foreach(collect($errors->messages())->only(['remedial', 'alasan_pencabutan'])->flatten() as $errRem)
                            <p>{{ $errRem }}</p>
                        @endforeach
                    </div>
                @endif

                @if($statusRemAdmin === 'disahkan')
                    <div class="p-4 rounded-xl bg-status-success-bg/60 border border-status-success-border text-xs space-y-1">
                        <p class="font-semibold text-status-success">
                            Disahkan oleh {{ $pengesahanRemAdmin['ttd_kaprodi_nama'] ?? '-' }}
                            @if(! empty($pengesahanRemAdmin['ttd_kaprodi_keterangan_an']))
                                ({{ $pengesahanRemAdmin['ttd_kaprodi_keterangan_an'] }})
                            @endif
                        </p>
                        @if(! empty($pengesahanRemAdmin['catatan_kaprodi']))
                            <p class="text-carbon-body">Catatan: {{ $pengesahanRemAdmin['catatan_kaprodi'] }}</p>
                        @endif
                    </div>
                @elseif($statusRemAdmin === 'dicabut')
                    <div class="p-4 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger space-y-1">
                        <p class="font-bold">Pengesahan Kaprodi dicabut oleh {{ $pengesahanRemAdmin['dicabut_oleh_nama'] ?? 'Kaprodi' }}</p>
                        <p class="text-carbon-body">Alasan: {{ $pengesahanRemAdmin['alasan_pencabutan'] ?? '-' }}</p>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    @if($dokRemAdmin && $dokRemAdmin->punyaBerkasFisik())
                        <a
                            href="{{ route('dokumen.lihat', $dokRemAdmin->id) }}"
                            target="_blank"
                            class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-status-info bg-surface text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors"
                        >
                            Lihat Formulir Remedial (PDF)
                        </a>
                        <a
                            href="{{ route('dokumen.unduh', $dokRemAdmin->id) }}"
                            class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-slate-warm bg-surface text-carbon text-xs font-semibold hover:bg-carrara transition-colors"
                        >
                            Unduh PDF
                        </a>
                    @endif
                </div>

                @if($statusRemAdmin !== 'disahkan' && $bisaSahkanRemAdmin)
                    <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.remedial-sahkan', $pengajuan->id) }}" class="pt-3 border-t border-slate-subtle space-y-3">
                        @csrf
                        <div class="space-y-1">
                            <label for="admin_catatan_remedial" class="block text-xs font-semibold text-carbon">Catatan Pengesahan (Opsional)</label>
                            <input
                                id="admin_catatan_remedial"
                                type="text"
                                name="catatan"
                                value="{{ old('catatan') }}"
                                placeholder="Contoh: Disahkan atas nama Ketua Program Studi setelah verifikasi berkas."
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon"
                            >
                        </div>
                        <button
                            type="submit"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-status-success text-white text-xs font-semibold hover:bg-status-success/90 transition-colors"
                        >
                            Sahkan a.n. Ketua Program Studi
                        </button>
                    </form>
                @endif

                @if($statusRemAdmin === 'disahkan' && $bisaCabutRemAdmin)
                    <div class="pt-3 border-t border-slate-subtle" x-data="{ bukaCabutAdmin: false }">
                        <button
                            type="button"
                            @click="bukaCabutAdmin = true"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-milano bg-surface text-milano text-xs font-semibold hover:bg-milano-subtle transition-colors"
                        >
                            Cabut Pengesahan Kaprodi
                        </button>
                        <div x-show="bukaCabutAdmin" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-2xs">
                            <div @click.away="bukaCabutAdmin = false" class="bg-surface rounded-2xl border border-slate-warm p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-milano">Cabut Pengesahan TTD Kaprodi</h3>
                                <p class="text-xs text-carbon-body leading-relaxed">
                                    Dokumen dan kode QR pengesahan Kaprodi akan dibatalkan secara permanen.
                                </p>
                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.remedial-cabut', $pengajuan->id) }}" class="space-y-3">
                                    @csrf
                                    <textarea
                                        name="alasan_pencabutan"
                                        rows="3"
                                        required
                                        minlength="5"
                                        placeholder="Jelaskan alasan pencabutan pengesahan..."
                                        class="w-full p-3 rounded-xl border border-slate-warm bg-surface text-xs text-carbon"
                                    ></textarea>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="bukaCabutAdmin = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-slate-warm text-xs font-semibold text-carbon-body hover:bg-carrara">Batal</button>
                                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-milano text-white text-xs font-semibold hover:bg-milano-hover">Ya, Cabut Pengesahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- ================= SEKSI KHUSUS ALUR TTD LUAR (TTD INTERNAL, PROVISIONAL, & KONFIRMASI SIDE-BY-SIDE) ================= -->
        @if($butuhTtdLuar ?? false)
            @php
                $konfigTtdAdm = is_array($konfigTtdLuar ?? null)
                    ? $konfigTtdLuar
                    : app(\App\Services\PersetujuanTtdLuarService::class)->konfigurasiAlur($pengajuan);
                $butuhPaKaprodiAdm = (bool) ($konfigTtdAdm['butuh_pa_kaprodi'] ?? false);
                $dataTtdAdm = is_array($dataTtdLuar ?? null) ? $dataTtdLuar : [];
                $paTtdAdm = is_array($dataTtdAdm['dosen_pa'] ?? null) ? $dataTtdAdm['dosen_pa'] : [];
                $kaprodiTtdAdm = is_array($dataTtdAdm['kaprodi'] ?? null) ? $dataTtdAdm['kaprodi'] : [];
                $pemohonTtdAdm = is_array($dataTtdAdm['pemohon'] ?? null) ? $dataTtdAdm['pemohon'] : [];
                $scanTtdAdm = is_array($dataTtdAdm['scan_persetujuan'] ?? null) ? $dataTtdAdm['scan_persetujuan'] : [];
                $paSudahSahAdm = ($paTtdAdm['status'] ?? null) === 'disahkan';
                $kaprodiSudahSahAdm = ($kaprodiTtdAdm['status'] ?? null) === 'disahkan';
                $pemohonSudahSahAdm = ($pemohonTtdAdm['status'] ?? null) === 'disahkan';
                $dokumenAktifTtdLuar = $pengajuan->dokumenTerbitAktif ?? $pengajuan->dokumenSah;
                $dekanSudahSahAdm = $dokumenAktifTtdLuar !== null;
                $adalahTahapAwalTtdLuar = in_array($pengajuan->status->value, ['Diajukan', 'Dalam Verifikasi', 'Disetujui'], true);
            @endphp
            <div id="seksi-ttd-luar" class="bg-white p-6 rounded-2xl border-2 {{ $pengajuan->status->value === 'Menunggu Konfirmasi Akhir' ? 'border-[#BB080B]' : 'border-[#C9C5BE]' }} shadow-xs space-y-5 scroll-mt-24">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E2DFD9] pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Panel Pengesahan Digital &amp; Verifikasi TTD Pihak Luar</h2>
                        <p class="text-xs text-[#66625C] mt-0.5">
                            {{ $konfigTtdAdm['deskripsi_panel_admin'] }}
                        </p>
                    </div>
                    @if($dokumenAktifTtdLuar?->kode_kontrol)
                        <span class="px-2.5 py-1 rounded-lg bg-[#F0EDE8] border border-[#C9C5BE] font-mono text-xs font-bold text-[#191919]">
                            Kode Kontrol: {{ $dokumenAktifTtdLuar->kode_kontrol }}
                        </span>
                    @endif
                </div>

                <!-- Grid Pihak Internal -->
                <div class="grid grid-cols-1 sm:grid-cols-2 {{ $butuhPaKaprodiAdm ? 'lg:grid-cols-4' : '' }} gap-3 text-xs">
                    <div class="p-3.5 rounded-xl border {{ $pemohonSudahSahAdm ? 'border-[#B6DFCA] bg-[#EAF5ED]/50' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} space-y-1">
                        <span class="text-[11px] font-semibold text-[#66625C] block">1. Pemohon (QR Otomatis)</span>
                        <strong class="text-[#191919] block truncate">{{ $pemohonTtdAdm['nama'] ?? ($pemohonData['nama'] ?? '-') }}</strong>
                        <span class="font-bold text-[11px] {{ $pemohonSudahSahAdm ? 'text-[#1E6B37]' : 'text-[#66625C]' }}">
                            {{ $pemohonSudahSahAdm ? 'QR Sah' : 'Menunggu' }}
                        </span>
                    </div>

                    @if($butuhPaKaprodiAdm)
                        <div class="p-3.5 rounded-xl border {{ $paSudahSahAdm ? 'border-[#B6DFCA] bg-[#EAF5ED]/50' : 'border-[#F7DCB0] bg-[#FEF7E8]/60' }} space-y-2">
                            <div class="space-y-0.5">
                                <span class="text-[11px] font-semibold text-[#66625C] block">2. Dosen PA (Clearance #1)</span>
                                <strong class="text-[#191919] block truncate">{{ $paTtdAdm['nama'] ?? 'Belum terhubung relasi PA' }}</strong>
                                <span class="font-bold text-[11px] {{ $paSudahSahAdm ? 'text-[#1E6B37]' : 'text-[#945B00]' }}">
                                    {{ $paSudahSahAdm ? (! empty($paTtdAdm['keterangan_an']) ? 'Disahkan a.n. PA' : 'Paraf Digital Sah') : 'Menunggu Dosen PA' }}
                                </span>
                            </div>
                            @if($adalahTahapAwalTtdLuar && ! $paSudahSahAdm && ($bisaSahkanPaTtdLuar ?? false))
                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-pa', $pengajuan->id) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full min-h-[38px] px-3 py-1.5 rounded-lg border border-[#1E6B37] bg-white text-[#1E6B37] text-[11px] font-bold hover:bg-[#EAF5ED] transition-colors"
                                    >
                                        Sahkan a.n. Dosen PA
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-xl border {{ $kaprodiSudahSahAdm ? 'border-[#B6DFCA] bg-[#EAF5ED]/50' : 'border-[#F7DCB0] bg-[#FEF7E8]/60' }} space-y-2">
                            <div class="space-y-0.5">
                                <span class="text-[11px] font-semibold text-[#66625C] block">3. Ketua Program Studi</span>
                                <strong class="text-[#191919] block truncate">{{ $kaprodiTtdAdm['nama'] ?? 'Belum ditetapkan' }}</strong>
                                <span class="font-bold text-[11px] {{ $kaprodiSudahSahAdm ? 'text-[#1E6B37]' : 'text-[#945B00]' }}">
                                    {{ $kaprodiSudahSahAdm ? (! empty($kaprodiTtdAdm['keterangan_an']) ? 'Disahkan a.n. Kaprodi' : 'TTD Digital Sah') : 'Menunggu Kaprodi' }}
                                </span>
                            </div>
                            @if($adalahTahapAwalTtdLuar && ! $kaprodiSudahSahAdm && ($bisaSahkanKaprodiTtdLuar ?? false))
                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-kaprodi', $pengajuan->id) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full min-h-[38px] px-3 py-1.5 rounded-lg border border-[#1E6B37] bg-white text-[#1E6B37] text-[11px] font-bold hover:bg-[#EAF5ED] transition-colors"
                                    >
                                        Sahkan a.n. Kaprodi
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="p-3.5 rounded-xl border {{ $dekanSudahSahAdm ? 'border-[#B6DFCA] bg-[#EAF5ED]/50' : 'border-[#BCD8FA] bg-[#EBF3FC]/60' }} space-y-1">
                        <span class="text-[11px] font-semibold text-[#66625C] block">{{ $butuhPaKaprodiAdm ? '4. Dekan FRS' : '2. Dekan FRS' }}</span>
                        <strong class="text-[#191919] block truncate">{{ $dokumenAktifTtdLuar?->penandatangan_snapshot['nama'] ?? 'Menunggu Penerbitan' }}</strong>
                        <span class="font-bold text-[11px] {{ $dekanSudahSahAdm ? 'text-[#1E6B37]' : 'text-[#1B4D89]' }}">
                            {{ $dekanSudahSahAdm ? ($dokumenAktifTtdLuar->isSah() ? 'Sah Final & Lengkap' : 'Terbit ('.$konfigTtdAdm['label_status_menunggu_ttd'].')') : 'Menunggu Verifikasi & TTD' }}
                        </span>
                    </div>
                </div>

                @if($pengajuan->status->value === 'Menunggu TTD Luar' && $dokumenAktifTtdLuar)
                    <div class="p-4 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-[#945B00]">Menunggu Pemohon Mengembalikan Scan Berparaf</p>
                                <p class="text-[#403E3B] mt-0.5">
                                    Nomor Surat: <strong class="font-mono text-[#191919]">{{ $dokumenAktifTtdLuar->nomor_surat }}</strong>
                                    @if($pengajuan->batas_ttd_luar_pada)
                                        &bull; Batas SLA: <strong class="text-[#191919] tabular-nums">{{ $pengajuan->batas_ttd_luar_pada->copy()->setTimezone('Asia/Makassar')->format('d/m/Y') }}</strong>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if($dokumenAktifTtdLuar->punyaBerkasFisik())
                                    <a href="{{ route('dokumen.lihat', $dokumenAktifTtdLuar->id) }}" target="_blank" class="min-h-[40px] px-3.5 py-2 rounded-xl bg-[#1B4D89] text-white font-semibold hover:bg-[#153D6D] inline-flex items-center">
                                        Lihat PDF Ber-TTD Dekan
                                    </a>
                                @endif
                                <a href="{{ route('verifikasi', $dokumenAktifTtdLuar->token_qr) }}" target="_blank" class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] font-semibold hover:bg-[#F0EDE8] inline-flex items-center">
                                    Cek Status QR
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                @if($pengajuan->status->value === 'Menunggu Konfirmasi Akhir')
                    <!-- Pemeriksaan Side-by-Side: PDF Asli Terbitan Sistem vs Scan Berparaf Mahasiswa -->
                    <div class="space-y-4 pt-2 border-t border-[#E2DFD9]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EBF3FC] text-[#1B4D89] border border-[#BCD8FA]">TAHAP 4 · KONFIRMASI AKHIR</span>
                                <h3 class="text-sm font-bold text-[#191919] mt-1">Perbandingan Dokumen Asli vs Scan Berparaf Mahasiswa</h3>
                            </div>
                            @if($dokumenAktifTtdLuar?->kode_kontrol)
                                <span class="font-mono text-xs font-bold text-[#BB080B]">Cocokkan Kode Kontrol: {{ $dokumenAktifTtdLuar->kode_kontrol }}</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <!-- Kiri: PDF Asli Terbitan Sistem -->
                            <div class="rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 overflow-hidden flex flex-col">
                                <div class="px-4 py-2.5 bg-[#E8E5DF] border-b border-[#C9C5BE] flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-[#191919]">1. PDF Asli Terbitan Sistem</span>
                                    @if($dokumenAktifTtdLuar?->punyaBerkasFisik())
                                        <a href="{{ route('dokumen.lihat', $dokumenAktifTtdLuar->id) }}" target="_blank" class="font-semibold text-[#1B4D89] hover:underline">Buka Tab Baru</a>
                                    @endif
                                </div>
                                @if($dokumenAktifTtdLuar?->punyaBerkasFisik())
                                    <iframe src="{{ route('dokumen.lihat', $dokumenAktifTtdLuar->id) }}" title="PDF Asli Terbitan Sistem" class="w-full h-[380px] bg-white"></iframe>
                                @else
                                    <div class="p-6 text-xs text-[#66625C] text-center">Berkas PDF sistem tidak tersedia.</div>
                                @endif
                            </div>

                            <!-- Kanan: Scan Berparaf Mahasiswa -->
                            <div class="rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/40 overflow-hidden flex flex-col">
                                <div class="px-4 py-2.5 bg-[#E8E5DF] border-b border-[#C9C5BE] flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-[#191919]">2. Scan Berparaf Unggahan Pemohon</span>
                                    @if($berkasScanTtdLuar ?? null)
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('berkas.lihat', $berkasScanTtdLuar->id) }}" target="_blank" class="font-semibold text-[#1B4D89] hover:underline">Buka Tab Baru</a>
                                            <a href="{{ route('berkas.unduh', $berkasScanTtdLuar->id) }}" class="font-semibold text-[#191919] hover:underline">Unduh</a>
                                        </div>
                                    @endif
                                </div>
                                @if($berkasScanTtdLuar ?? null)
                                    @if(str_starts_with((string) $berkasScanTtdLuar->mime, 'image/'))
                                        <div class="h-[380px] overflow-auto bg-white p-3 flex items-start justify-center">
                                            <img src="{{ route('berkas.lihat', $berkasScanTtdLuar->id) }}" alt="Scan Berparaf Pemohon" class="max-w-full h-auto rounded border border-[#E2DFD9]">
                                        </div>
                                    @else
                                        <iframe src="{{ route('berkas.lihat', $berkasScanTtdLuar->id) }}" title="Scan Berparaf Unggahan Pemohon" class="w-full h-[380px] bg-white"></iframe>
                                    @endif
                                @else
                                    <div class="p-6 text-xs text-[#BB080B] text-center">Berkas scan belum ditemukan.</div>
                                @endif
                            </div>
                        </div>

                        <!-- Form Konfirmasi Selesai + Checklist + Tombol Minta Unggah Ulang Scan -->
                        <div class="p-4 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-4">
                            <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan->id) }}" class="space-y-4">
                                @csrf
                                <div class="space-y-2 text-xs">
                                    <span class="font-bold text-[#191919] block">Checklist Pemeriksaan Visual Sebelum Konfirmasi Akhir:</span>
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="cek_kode_kontrol" value="1" required class="mt-0.5 rounded border-[#C9C5BE] text-[#1E6B37] focus:ring-[#1E6B37]">
                                        <span class="text-[#403E3B]">Nomor surat dan <strong>Kode Kontrol ({{ $dokumenAktifTtdLuar?->kode_kontrol ?? '-' }})</strong> pada scan cocok dengan PDF terbitan sistem.</span>
                                    </label>
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="cek_data_identitas" value="1" required class="mt-0.5 rounded border-[#C9C5BE] text-[#1E6B37] focus:ring-[#1E6B37]">
                                        <span class="text-[#403E3B]">{{ $konfigTtdAdm['checklist_identitas'] }}</span>
                                    </label>
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="cek_paraf_lengkap" value="1" required class="mt-0.5 rounded border-[#C9C5BE] text-[#1E6B37] focus:ring-[#1E6B37]">
                                        <span class="text-[#403E3B]">{{ $konfigTtdAdm['checklist_paraf'] }}</span>
                                    </label>
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="cek_keterbacaan" value="1" required class="mt-0.5 rounded border-[#C9C5BE] text-[#1E6B37] focus:ring-[#1E6B37]">
                                        <span class="text-[#403E3B]">Hasil pindaian utuh, tidak terpotong, dan seluruh teks serta QR terbaca jelas.</span>
                                    </label>
                                </div>

                                <div class="space-y-1">
                                    <label for="catatan_konfirmasi_ttd_luar" class="block text-xs font-semibold text-[#191919]">Catatan Konfirmasi (Opsional)</label>
                                    <input
                                        id="catatan_konfirmasi_ttd_luar"
                                        type="text"
                                        name="catatan_konfirmasi"
                                        placeholder="{{ $konfigTtdAdm['placeholder_catatan_konfirmasi'] }}"
                                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                    >
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#E2DFD9]">
                                    <button
                                        type="submit"
                                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] inline-flex items-center gap-2 transition-colors shadow-xs"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>Konfirmasi Selesai &amp; Sahkan QR Final</span>
                                    </button>
                                </div>
                            </form>

                            <!-- Modal Minta Unggah Ulang Scan (Tanpa Batalkan TTD Dekan) -->
                            <div class="pt-3 border-t border-[#E2DFD9]" x-data="{ bukaRevisiScan: false }">
                                <button
                                    type="button"
                                    @click="bukaRevisiScan = true"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-[#945B00] bg-white text-[#945B00] text-xs font-semibold hover:bg-[#FEF7E8] transition-colors"
                                >
                                    Minta Unggah Ulang Scan (Tanpa Batalkan TTD Dekan)
                                </button>
                                <div x-show="bukaRevisiScan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                                    <div @click.away="bukaRevisiScan = false" class="bg-white rounded-2xl border border-[#C9C5BE] p-6 max-w-md w-full shadow-xl space-y-4">
                                        <h3 class="text-sm font-bold text-[#945B00]">Minta Unggah Ulang Scan Persetujuan</h3>
                                        <p class="text-xs text-[#403E3B] leading-relaxed">
                                            Status pengajuan kembali ke <strong>Menunggu TTD Luar</strong> agar pemohon mengunggah ulang pindaian yang lebih jelas/lengkap. Nomor surat dan TTD Dekan tetap berlaku.
                                        </p>
                                        <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.ttd-luar.unggah-ulang-scan', $pengajuan->id) }}" class="space-y-3">
                                            @csrf
                                            <div>
                                                <label for="catatan_revisi_scan_modal" class="block text-xs font-bold text-[#191919] mb-1">Alasan / Bagian yang Kurang <span class="text-[#BB080B]">*</span></label>
                                                <textarea
                                                    id="catatan_revisi_scan_modal"
                                                    name="catatan_revisi_scan"
                                                    rows="3"
                                                    required
                                                    minlength="5"
                                                    placeholder="{{ $konfigTtdAdm['placeholder_revisi_scan'] }}"
                                                    class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                                                ></textarea>
                                            </div>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" @click="bukaRevisiScan = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-[#403E3B] hover:bg-[#F0EDE8]">Batal</button>
                                                <button type="submit" class="min-h-[40px] px-4 py-1.5 rounded-xl bg-[#945B00] text-white text-xs font-bold hover:bg-[#7A4B00]">Kirim Permintaan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- ================= SEKSI 3: CATATAN INTERNAL FAKULTAS ================= -->
        <div id="seksi-catatan-internal" class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4 scroll-mt-24">
            <div class="border-b border-[#C9C5BE]/60 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Catatan Internal Fakultas</h2>
                    <p class="text-xs text-neutral-500">Catatan khusus antar-staf Tata Usaha & Pimpinan. Tidak dapat dilihat oleh pemohon.</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-neutral-200 text-neutral-600">Privat</span>
            </div>

            @if(session('status_catatan'))
                <x-alert tipe="sukses" :pesan="session('status_catatan')" bisa-ditutup />
            @endif

            <!-- Riwayat Catatan Internal -->
            <div class="space-y-2.5">
                @forelse($pengajuan->catatanInternal as $cat)
                    <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 text-xs">
                        <div class="flex items-center justify-between text-[11px] text-neutral-500 mb-1">
                            <strong>{{ $cat->user?->name ?? 'Staf' }}</strong>
                            <span>{{ $cat->created_at ? $cat->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</span>
                        </div>
                        <p class="text-neutral-800 leading-relaxed">{{ $cat->catatan }}</p>
                    </div>
                @empty
                    <p class="text-xs text-neutral-400 italic">Belum ada catatan internal.</p>
                @endforelse
            </div>

            <!-- Form Tambah Catatan Internal -->
            <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.catatan', $pengajuan->id) }}" class="flex gap-2 pt-2">
                @csrf
                <input 
                    type="text" 
                    name="catatan" 
                    required 
                    placeholder="Tulis catatan internal baru..." 
                    class="flex-1 min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                <button 
                    type="submit" 
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] shrink-0 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                >
                    Tambah Catatan
                </button>
            </form>
        </div>

        <!-- ================= SEKSI 4: KEPUTUSAN & TINDAKAN VERIFIKASI ================= -->
        @php
            $riwayatDokumenDibatalkan = $pengajuan->dokumen->where('status', \App\Enums\StatusDokumen::Dibatalkan);
        @endphp
        @if($riwayatDokumenDibatalkan->isNotEmpty())
            <div class="bg-[#FDE8E8]/40 p-5 rounded-2xl border border-[#F8B4B4] shadow-xs space-y-2.5 text-xs">
                <div class="font-bold text-[#BB080B]">Riwayat Dokumen Dibatalkan ({{ $riwayatDokumenDibatalkan->count() }})</div>
                <div class="space-y-2">
                    @foreach($riwayatDokumenDibatalkan as $dokBatal)
                        <div class="p-3 rounded-xl bg-white border border-[#F8B4B4] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="font-mono font-bold text-[#191919]">{{ $dokBatal->nomor_surat }}</div>
                                <p class="text-neutral-700">{{ $dokBatal->alasan_pembatalan }}</p>
                                <span class="text-[10px] text-neutral-500">
                                    Dibatalkan oleh {{ $dokBatal->dibatalkanOleh?->name ?? 'Verifikator' }}
                                    &bull; {{ $dokBatal->dibatalkan_pada ? $dokBatal->dibatalkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                                </span>
                            </div>
                            <a href="{{ url('/verifikasi/' . $dokBatal->token_qr) }}" target="_blank" class="text-[11px] font-semibold text-[#BB080B] hover:underline shrink-0">
                                Cek Status QR Lama
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($pengajuan->status->value === 'Diterbitkan')
            @php
                $daftarDokumenSah = $pengajuan->relationLoaded('dokumenSahSemua')
                    ? $pengajuan->dokumenSahSemua
                    : $pengajuan->dokumenSahSemua()->with('berkas')->get();
                $dokumenUtama = $daftarDokumenSah->first() ?? $pengajuan->dokumenSah;
            @endphp
            <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-[#1E6B37] inline-block mb-1">DOKUMEN TELAH DITERBITKAN</span>
                        <h2 class="text-base font-bold text-[#191919]">
                            {{ $daftarDokumenSah->count() > 1 ? 'Dokumen Resmi Terbit ('.$daftarDokumenSah->count().' Dokumen)' : 'Dokumen Resmi Terbit' }}
                        </h2>
                        <p class="text-xs text-neutral-500">Dokumen telah sah bertanda tangan digital QR Code dan tersimpan di repositori privat.</p>
                    </div>
                    @if($daftarDokumenSah->count() === 1 && $dokumenUtama)
                        <div class="text-right">
                            <span class="text-xs text-neutral-400 block">Nomor Surat Dinas:</span>
                            <span class="text-sm font-bold font-mono text-[#191919]">{{ $dokumenUtama->nomor_surat }}</span>
                        </div>
                    @endif
                </div>

                @foreach($daftarDokumenSah as $dok)
                    <div class="{{ !$loop->first ? 'pt-4 border-t border-[#C9C5BE]/60' : '' }} space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-[#191919]">{{ $dok->labelJenisDokumen() }}</h3>
                            <span class="text-xs font-bold font-mono text-[#1E6B37]">{{ $dok->nomor_surat }}</span>
                        </div>

                        <div class="p-4 rounded-xl bg-green-50/60 border border-green-200 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-neutral-500 block">Tanggal Diterbitkan:</span>
                                <strong class="text-[#191919]">{{ $dok->diterbitkan_pada ? $dok->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Token Verifikasi Publik:</span>
                                <strong class="font-mono text-[#1B4D89]">{{ $dok->token_qr ?? '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Integritas Hash (SHA-256):</span>
                                <span class="font-mono text-[10px] text-neutral-600 truncate block" title="{{ $dok->hash_sha256 }}">{{ substr($dok->hash_sha256 ?? '', 0, 16) }}...</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if($dok->punyaBerkasFisik())
                                <a 
                                    href="{{ route('dokumen.lihat', $dok->id) }}" 
                                    target="_blank"
                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-bold hover:bg-[#153D6D] transition-all flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Buka Dokumen PDF</span>
                                </a>

                                <a 
                                    href="{{ route('dokumen.unduh', $dok->id) }}" 
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-neutral-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh PDF</span>
                                </a>
                            @endif

                            @if($dok->token_qr)
                                <a 
                                    href="{{ url('/verifikasi/' . $dok->token_qr) }}" 
                                    target="_blank"
                                    class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1E6B37] text-[#1E6B37] text-xs font-semibold hover:bg-green-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Laman Verifikasi Publik</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if($dokumenUtama && Auth::user()?->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::Dekan, \App\Enums\PeranKode::SuperAdmin]))
                    <div class="pt-3 border-t border-[#C9C5BE]/60" x-data="{ bukaModalBatalDokumen: false }">
                        <button 
                            type="button" 
                            @click="bukaModalBatalDokumen = true"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-[#BB080B] text-[#BB080B] text-xs font-semibold hover:bg-red-50 transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            <span>{{ $daftarDokumenSah->count() > 1 ? 'Batalkan Paket Dokumen' : 'Batalkan Dokumen' }}</span>
                        </button>

                        <div x-show="bukaModalBatalDokumen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div @click.away="bukaModalBatalDokumen = false" class="bg-white rounded-2xl p-6 max-w-lg w-full shadow-xl border-2 border-[#BB080B] space-y-4">
                                <h3 class="text-sm font-bold text-[#BB080B]">Batalkan Dokumen Resmi ({{ $dokumenUtama->nomor_surat }})</h3>
                                <p class="text-xs text-neutral-600 leading-relaxed">
                                    Dokumen dan token QR lama akan dicabut secara permanen sehingga pemindaian QR lama menampilkan status <strong>Dibatalkan</strong>. Tiket akan dikembalikan sebagai Perlu Revisi agar pemohon memperbaiki data/berkas dan mengirim ulang revisi sebelum dokumen baru diterbitkan.
                                </p>

                                <form method="POST" action="{{ route('dokumen.batalkan', $dokumenUtama->id) }}" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-bold text-[#191919] mb-1">
                                            Alasan Pembatalan Dokumen <span class="text-[#BB080B]">* (Min. 5 Karakter)</span>
                                        </label>
                                        <textarea 
                                            name="alasan_pembatalan" 
                                            rows="3" 
                                            required 
                                            minlength="5" 
                                            maxlength="1000" 
                                            placeholder="Contoh: Terdapat kesalahan redaksi nama instansi/tanggal, perlu diverifikasi ulang..."
                                            class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        ></textarea>
                                    </div>

                                    <div class="space-y-2 p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]">
                                        <span class="block text-xs font-bold text-[#191919]">Tindak Lanjut Setelah Pembatalan</span>
                                        <p class="text-xs text-[#191919]">
                                            <strong class="block">Batalkan Dokumen &amp; Kembalikan sebagai Perlu Revisi</strong>
                                            <span class="text-[11px] text-neutral-600">Dokumen lama dicabut permanen (QR lama tidak sah) dan tiket kembali berstatus Perlu Revisi. Pemohon wajib memperbaiki data/berkas lalu mengirim ulang revisi sebelum dokumen baru dapat diterbitkan.</span>
                                        </p>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-2">
                                        <button type="button" @click="bukaModalBatalDokumen = false" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors">
                                            Batal
                                        </button>
                                        <button type="submit" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl bg-[#BB080B] text-white font-bold hover:bg-[#990609] transition-colors">
                                            Cabut Dokumen
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @elseif($pengajuan->status->value === 'Disetujui' && $pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen')
            @if(($pengajuan->layanan?->kode === 'sk-ormawa') || ($pengajuan->layanan?->slug === 'sk-ormawa'))
                <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-[#1E6B37] inline-block mb-1">
                                PERMOHONAN DISETUJUI
                            </span>
                            <h2 class="text-base font-bold text-[#191919]">
                                Legalitas &amp; Berkas Ormawa Tercatat
                            </h2>
                            <p class="text-xs text-neutral-500">
                                Permohonan telah disetujui. Data organisasi beserta berkas persyaratan yang diberikan telah tersimpan pada Master Data Organisasi Mahasiswa (Ormawa).
                            </p>
                        </div>
                        @if(auth()->user()?->can('lihat-master-data'))
                            <a
                                href="{{ $ormawaTerkait ? route('dasbor.super-admin.master-data.ormawa.show', $ormawaTerkait) : route('dasbor.super-admin.master-data.ormawa') }}"
                                class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-colors inline-flex items-center gap-2 shrink-0"
                            >
                                <span>Lihat di Master Data Ormawa</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-[#1E6B37] inline-block mb-1">
                                PERMOHONAN DISETUJUI
                            </span>
                            <h2 class="text-base font-bold text-[#191919]">
                                Penyelesaian Berkas Permohonan
                            </h2>
                            <p class="text-xs text-neutral-500">
                                Permohonan telah disetujui. Layanan ini bertipe input-only (pendataan internal tanpa penerbitan dokumen dinas fisik / nomor surat).
                            </p>
                        </div>
                    </div>

                    <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 text-xs text-emerald-900 leading-relaxed flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <strong>Layanan Input-Only Berhasil Diproses:</strong> Seluruh berkas persyaratan telah diverifikasi sah dan diarsipkan pada sistem tata usaha fakultas. Tidak ada dokumen PDF resmi yang diterbitkan untuk layanan ini.
                        </div>
                    </div>
                </div>
            @endif
        @elseif(in_array($pengajuan->status->value, ['Menunggu TTD Luar', 'Menunggu Konfirmasi Akhir'], true))
            {{-- Panel aksi utama untuk Menunggu TTD Luar dan Konfirmasi Akhir berada di #seksi-ttd-luar --}}
        @elseif($pengajuan->status->value === 'Selesai')
            @php
                $dokumenSelesai = $pengajuan->dokumenSah ?? $pengajuan->dokumenTerbitAktif;
            @endphp
            <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-[#1E6B37] inline-block mb-1">PERMOHONAN SELESAI · SAH LENGKAP</span>
                        <h2 class="text-base font-bold text-[#191919]">Layanan Telah Diselesaikan</h2>
                        <p class="text-xs text-neutral-500">Seluruh proses administrasi untuk pengajuan tiket <span class="font-mono font-semibold text-[#191919]">{{ $pengajuan->nomor_tiket }}</span> telah selesai.</p>
                    </div>
                    @if($dokumenSelesai)
                        <div class="text-right">
                            <span class="text-xs text-neutral-400 block">Nomor Surat Dinas:</span>
                            <span class="text-sm font-bold font-mono text-[#191919]">{{ $dokumenSelesai->nomor_surat }}</span>
                        </div>
                    @endif
                </div>
                @if($dokumenSelesai)
                    <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-[#E2DFD9]">
                        @if($dokumenSelesai->punyaBerkasFisik())
                            <a href="{{ route('dokumen.lihat', $dokumenSelesai->id) }}" target="_blank" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-bold hover:bg-[#153D6D] inline-flex items-center">
                                Lihat PDF Terbitan Sistem
                            </a>
                        @endif
                        @if($berkasScanTtdLuar ?? null)
                            <a href="{{ route('berkas.lihat', $berkasScanTtdLuar->id) }}" target="_blank" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#1E6B37] text-[#1E6B37] text-xs font-bold hover:bg-[#EAF5ED] inline-flex items-center">
                                Lihat Scan Berparaf Terkonfirmasi
                            </a>
                        @endif
                        @if($dokumenSelesai->token_qr)
                            <a href="{{ url('/verifikasi/' . $dokumenSelesai->token_qr) }}" target="_blank" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8] inline-flex items-center">
                                Laman Verifikasi Publik QR
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @elseif(in_array($pengajuan->status->value, ['Ditolak', 'Perlu Revisi'], true))
            <div class="bg-white p-6 rounded-2xl border-2 border-[#BB080B] shadow-sm space-y-4">
                <div class="space-y-1">
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4] inline-block mb-1">DITOLAK &middot; MENUNGGU PERBAIKAN</span>
                    <h2 class="text-base font-bold text-[#191919]">Pengajuan Ditolak — Menunggu Perbaikan Pemohon</h2>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Tiket <strong class="font-mono text-[#191919]">{{ $pengajuan->nomor_tiket }}</strong> telah dikeluarkan dari daftar tungguan verifikasi (tidak dihapus). Jika pemohon memperbaiki data/berkas dan mengirim ulang, pengajuan akan otomatis masuk kembali ke daftar verifikasi.
                    </p>
                </div>

                @if($pengajuan->alasan_penolakan)
                    <div class="p-3.5 rounded-xl bg-[#FDE8E8]/70 border border-[#F8B4B4] text-xs text-[#191919]">
                        <span class="font-bold text-[#BB080B] block mb-1">Catatan Penolakan / Instruksi Perbaikan:</span>
                        &ldquo;{{ $pengajuan->alasan_penolakan }}&rdquo;
                    </div>
                @endif

                <div class="p-3.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-neutral-500 block">Ditolak Oleh:</span>
                        <strong class="text-[#191919]">{{ $pengajuan->ditolakOleh?->name ?? 'Verifikator Fakultas' }}</strong>
                    </div>
                    <div>
                        <span class="text-neutral-500 block">Waktu Penolakan:</span>
                        <strong class="text-[#191919] tabular-nums">{{ $pengajuan->ditolak_pada ? $pengajuan->ditolak_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : ($pengajuan->updated_at ? $pengajuan->updated_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-') }}</strong>
                    </div>
                </div>
            </div>
        @else
            @php
                $daftarButirRevisi = $persyaratanPemohon
                    ->filter(fn ($syarat) => ($statusPersyaratan[$syarat->id]?->status ?? null) === \App\Enums\StatusPersyaratan::Ditolak)
                    ->map(fn ($syarat) => [
                        'nama' => $syarat->nama_persyaratan,
                        'catatan' => $statusPersyaratan[$syarat->id]?->catatan_revisi ?? '',
                    ]);
                $adaSyaratWajibBelumSesuai = $persyaratanPemohon
                    ->contains(fn ($syarat) => $syarat->wajib && ($statusPersyaratan[$syarat->id]?->status ?? null) !== \App\Enums\StatusPersyaratan::Sesuai);
                $ringkasanAlasanDefault = $daftarButirRevisi->isNotEmpty()
                    ? "Mohon perbaiki berkas berikut:\n" . $daftarButirRevisi->values()->map(fn ($item, $idx) => ($idx + 1) . '. ' . $item['nama'] . ': ' . ($item['catatan'] ?: 'Perlu diperbaiki.'))->implode("\n")
                    : '';
            @endphp
            <div class="bg-white p-6 rounded-2xl {{ $sedangDiprosesTurnitin ? 'border border-[#C9C5BE]' : 'border-2 border-[#BB080B]' }} shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">
                            @if($sedangDiprosesTurnitin)
                                Tindak Lanjut Berkas
                            @elseif($isTurnitin)
                                Keputusan Verifikasi Berkas
                            @else
                                Keputusan Verifikasi Permohonan
                            @endif
                        </h2>
                        @if(! $isTurnitin)
                            <p class="text-xs text-neutral-500">
                                Tentukan tindak lanjut verifikasi berkas dan data permohonan pemohon.
                            </p>
                        @endif
                    </div>

                    @if($pengajuan->layanan?->kerangka_pdf !== 'tanpa_dokumen' && ! $isTurnitin)
                    @php
                        $isGedungGabunganAdmin = ($pengajuan->layanan?->kode === '05_peminjaman_gedung')
                            && ! in_array(trim((string) ($pengajuan->snapshot_data['data_form']['mode_layanan_gedung'] ?? '')), [
                                \App\Services\PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                                \App\Services\PenerbitanService::MODE_GEDUNG_SAJA,
                            ], true);
                    @endphp
                    @if($isGedungGabunganAdmin)
                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                href="{{ route('dasbor.admin-fakultas.antrean.pratinjau', ['pengajuan' => $pengajuan->id, 'jenis_pratinjau' => 'permohonan']) }}"
                                target="_blank"
                                class="min-h-[44px] px-3.5 py-2 rounded-xl border border-status-info text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Pratinjau Permohonan Gedung</span>
                            </a>
                            <a
                                href="{{ route('dasbor.admin-fakultas.antrean.pratinjau', ['pengajuan' => $pengajuan->id, 'jenis_pratinjau' => 'izin']) }}"
                                target="_blank"
                                class="min-h-[44px] px-3.5 py-2 rounded-xl border border-status-info text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Pratinjau Izin Kegiatan</span>
                            </a>
                        </div>
                    @else
                        <a
                            href="{{ $isYudisium && isset($urlPratinjauAwalSkl) ? $urlPratinjauAwalSkl : route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id) }}"
                            @if($isYudisium && $pendaftaranYudisium)
                                x-data="{ urlPratinjau: @js($urlPratinjauAwalSkl ?? route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id)) }"
                                @yudisium-skl-ubah.window="urlPratinjau = $event.detail.urlPratinjau"
                                :href="urlPratinjau"
                            @endif
                            target="_blank"
                            class="min-h-[44px] px-3.5 py-2 rounded-xl border border-status-info text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-info"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Pratinjau Dokumen</span>
                        </a>
                    @endif
                    @endif
                </div>

                @if(! empty($infoPembayaran) && ($infoPembayaran['nominal'] ?? 0) > 0)
                    <div class="p-4 rounded-xl border {{ ($infoPembayaran['status'] ?? '') === 'lunas' ? 'bg-status-success-bg/60 border-status-success-border' : 'bg-carrara/70 border-slate-warm' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-carbon">Pembayaran {{ $infoPembayaran['sumber_dana'] }}</span>
                                @if(($infoPembayaran['status'] ?? '') === 'lunas')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-status-success-bg text-status-success border border-status-success-border">Lunas Sah</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-status-warning-bg text-status-warning border border-status-warning-border">Tercatat Otomatis Saat Disetujui</span>
                                @endif
                            </div>
                            <p class="text-carbon-body tabular-nums">
                                Nominal Baku: <strong class="text-carbon">Rp {{ number_format((int) $infoPembayaran['nominal'], 0, ',', '.') }}</strong>
                                @if(! empty($infoPembayaran['rincian_tarif']))
                                    <span class="text-carbon-muted">({{ $infoPembayaran['rincian_tarif'] }})</span>
                                @endif
                            </p>
                            @if(($infoPembayaran['status'] ?? '') !== 'lunas')
                                <p class="text-[11px] text-carbon-muted">
                                    Pastikan slip transfer sesuai. Menyetujui permohonan otomatis mencatat dana masuk dan menerbitkan Kwitansi Resmi ber-QR tanpa input manual.
                                </p>
                            @elseif(! empty($infoPembayaran['kwitansi']))
                                <p class="text-[11px] font-mono text-status-success">
                                    Kwitansi: {{ $infoPembayaran['kwitansi']->nomor_surat }}
                                </p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if(! empty($infoPembayaran['berkas_url']))
                                <a
                                    href="{{ $infoPembayaran['berkas_url'] }}"
                                    target="_blank"
                                    class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-slate-warm bg-surface hover:bg-carrara text-xs font-semibold text-carbon transition-colors"
                                >
                                    Lihat Slip Transfer
                                </a>
                            @endif
                            @if(! empty($infoPembayaran['kwitansi']) && $infoPembayaran['kwitansi']->punyaBerkasFisik())
                                <a
                                    href="{{ route('dokumen.unduh', $infoPembayaran['kwitansi']->id) }}"
                                    class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-status-success-border bg-status-success-bg text-status-success hover:opacity-90 text-xs font-semibold transition-opacity"
                                >
                                    Unduh Kwitansi
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if($daftarButirRevisi->isNotEmpty())
                    <div class="p-3.5 rounded-xl bg-status-warning-bg border border-status-warning-border text-xs text-status-warning space-y-1">
                        <div class="font-bold">Terdapat {{ $daftarButirRevisi->count() }} butir berkas bertanda Perlu Revisi.</div>
                        <p class="leading-relaxed">Catatan revisi per berkas akan dirangkum otomatis saat Anda menekan <strong>Kembalikan untuk Revisi</strong>.</p>
                    </div>
                @elseif($isYudisium && $pendaftaranYudisium && ! ($siapTerbitSkl ?? false))
                    <p class="text-xs text-status-warning bg-status-warning-bg border border-status-warning-border p-3 rounded-xl">
                        Penerbitan SKL menunggu persetujuan <strong>Dosen PA</strong> dan <strong>Ketua Program Studi</strong> pada Surat Persetujuan Yudisium.
                    </p>
                @elseif($isYudisium && ! $kelulusanYudisiumLengkap)
                    <p class="text-xs text-status-info bg-status-info-bg border border-status-info-border p-3 rounded-xl">
                        Isi <strong>IPK Kumulatif</strong>, <strong>Total SKS Lulus</strong>, dan <strong>Tanggal Lulus</strong> pada panel <strong>Data Yudisium &amp; Kelulusan (SKL)</strong>, lalu klik <strong>Setujui &amp; Terbitkan SKL</strong> (atau simpan dulu untuk mengecek pratinjau PDF).
                    </p>
                @elseif($isYudisium)
                    <p class="text-xs text-status-success bg-status-success-bg border border-status-success-border p-3 rounded-xl">
                        Data kelulusan resmi sudah lengkap. Klik <strong>Setujui &amp; Terbitkan SKL</strong> untuk menerbitkan SKL resmi bertanda tangan digital QR Code.
                    </p>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @if($isYudisium && $pendaftaranYudisium && ($bolehInputKelulusan ?? false) && ! $pengajuan->dokumenSah)
                        <button
                            type="button"
                            x-data="{}"
                            @click="window.dispatchEvent(new CustomEvent('buka-terbitkan-skl'))"
                            @disabled(! ($siapTerbitSkl ?? false))
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-status-success text-white text-xs font-semibold hover:bg-status-success/90 transition-colors inline-flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Setujui &amp; Terbitkan SKL</span>
                        </button>
                    @elseif(! $sedangDiprosesTurnitin && ! $isYudisium)
                    @php
                        $terkunciMenungguInternalTtdLuar = ($butuhTtdLuar ?? false) && ! ($pengesahanInternalTtdLuarLengkap ?? true);
                    @endphp
                    <div x-data="{ bukaSetujui: false }">
                        <button 
                            type="button" 
                            @click="bukaSetujui = true"
                            @disabled($terkunciMenungguInternalTtdLuar)
                            title="{{ $terkunciMenungguInternalTtdLuar ? 'Selesaikan pengesahan digital Dosen PA dan Kaprodi terlebih dahulu pada Panel Pengesahan Digital di atas.' : '' }}"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-all shadow-xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37] disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ $isTurnitin ? 'Setujui Berkas & Proses Turnitin' : (($butuhTtdLuar ?? false) ? 'Setujui & Terbitkan Lembar Persetujuan Dekan' : 'Setujui Permohonan') }}</span>
                        </button>

                        <div x-show="bukaSetujui" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div @click.away="bukaSetujui = false" class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-[#191919]">
                                    {{ $isTurnitin ? 'Konfirmasi Persetujuan Berkas Turnitin' : (($butuhTtdLuar ?? false) ? ($konfigTtdLuar['judul_modal_terbit'] ?? 'Terbitkan Lembar Persetujuan Ber-TTD Dekan') : 'Konfirmasi Persetujuan Permohonan') }}
                                </h3>
                                <p class="text-xs text-neutral-600 leading-relaxed">
                                    @if($isTurnitin)
                                        Semua berkas persyaratan pemohon akan ditandai <strong>Sesuai</strong> dan dilanjutkan ke uji Turnitin. Lanjutkan?
                                    @elseif($butuhTtdLuar ?? false)
                                        {{ $konfigTtdLuar['deskripsi_modal_terbit'] ?? 'Seluruh berkas awal akan ditandai Sesuai dan Lembar Persetujuan ber-TTD Dekan akan diterbitkan. Pemohon akan diminta mencetak, melengkapi TTD/paraf pihak eksternal, lalu mengunggah hasil pindaian dalam 30 hari.' }} Lanjutkan?
                                    @elseif($pengajuan->layanan?->kerangka_pdf !== 'tanpa_dokumen')
                                        Semua berkas akan ditandai Sesuai. Dokumen resmi akan langsung diterbitkan dan dikirimkan ke pemohon. Lanjutkan?
                                    @else
                                        Semua berkas akan ditandai Sesuai dan permohonan disetujui. Lanjutkan?
                                    @endif
                                </p>
                                @if(! empty($infoPembayaran) && ($infoPembayaran['status'] ?? '') !== 'lunas' && ($infoPembayaran['nominal'] ?? 0) > 0)
                                    <div class="p-3 rounded-xl bg-status-success-bg border border-status-success-border text-xs text-status-success">
                                        Dana pembayaran {{ $infoPembayaran['sumber_dana'] }} sebesar <strong class="tabular-nums">Rp {{ number_format((int) $infoPembayaran['nominal'], 0, ',', '.') }}</strong> otomatis masuk dan Kwitansi Resmi ber-QR langsung diterbitkan ke pemohon.
                                    </div>
                                @endif
                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id) }}" class="flex items-center justify-end gap-2 pt-2">
                                    @csrf
                                    <button type="button" @click="bukaSetujui = false" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]">
                                        Tidak
                                    </button>
                                    <button type="submit" class="min-h-[40px] px-5 py-1.5 text-xs rounded-xl bg-[#1E6B37] text-white font-bold hover:bg-[#16532A] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]">
                                        Ya
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div x-data="{ bukaTolak: false }">
                        <button 
                            type="button" 
                            @click="bukaTolak = true"
                            class="min-h-[44px] px-4 py-2.5 rounded-xl border border-red-300 text-red-600 text-xs font-semibold hover:bg-red-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600"
                        >
                            Kembalikan untuk Revisi
                        </button>

                        <div x-show="bukaTolak" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
                            <div class="bg-surface rounded-2xl border border-slate-warm p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-status-danger">Kembalikan untuk Revisi</h3>
                                <p class="text-xs text-carbon-muted">Status menjadi Perlu Revisi. Pemohon memperbaiki data atau berkas sesuai catatan lalu mengirim ulang ke antrean.</p>

                                @if($daftarButirRevisi->isNotEmpty())
                                    <div class="p-3 rounded-xl bg-status-warning-bg border border-status-warning-border text-xs text-status-warning space-y-1.5">
                                        <div class="font-bold">Rangkuman Berkas Perlu Revisi:</div>
                                        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                                            @foreach($daftarButirRevisi as $butirRevisi)
                                                <li><strong>{{ $butirRevisi['nama'] }}:</strong> {{ $butirRevisi['catatan'] ?: 'Perlu diperbaiki.' }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @else
                                    <p class="text-xs text-status-info bg-status-info-bg border border-status-info-border p-3 rounded-xl">
                                        Tidak ada berkas yang ditandai <strong>Revisi Berkas</strong>. Anda tetap dapat mengembalikan pengajuan ini dengan mengisi catatan revisi di bawah (misalnya untuk perbaikan isian formulir atau hal penting lain selain berkas).
                                    </p>
                                @endif

                                <form method="POST" action="{{ route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id) }}" class="space-y-4">
                                    @csrf
                                    <textarea
                                        name="alasan_penolakan"
                                        rows="4"
                                        maxlength="1000"
                                        @if($daftarButirRevisi->isEmpty()) required minlength="3" @endif
                                        placeholder="{{ $daftarButirRevisi->isNotEmpty() ? 'Opsional — catatan per berkas digabung otomatis jika dikosongkan.' : 'Jelaskan bagian data atau hal yang perlu diperbaiki pemohon (minimal 3 karakter)...' }}"
                                        class="w-full p-2.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                                    >{{ old('alasan_penolakan', $ringkasanAlasanDefault) }}</textarea>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="bukaTolak = false" class="min-h-[40px] px-3.5 py-1.5 text-xs rounded-xl border border-slate-warm text-carbon-body hover:bg-carrara transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano">Batal</button>
                                        <button type="submit" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl bg-milano text-surface font-semibold hover:bg-milano-hover transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano">Kembalikan ke Pemohon</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- ================= SEKSI 5: LINIMASA PENGAJUAN ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="border-b border-[#C9C5BE]/60 pb-3">
                <h2 class="text-base font-bold text-[#191919]">Linimasa Jejak Audit Pengajuan</h2>
                <p class="text-xs text-neutral-500">Rekaman seluruh perpindahan status dan aksi verifikator (Waktu WITA).</p>
            </div>

            <x-linimasa :items="$linimasaData" />
        </div>
    </div>
</x-layouts.app>
