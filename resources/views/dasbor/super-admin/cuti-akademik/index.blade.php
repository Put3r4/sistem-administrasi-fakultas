@php
    $ekstrakTahunAwal = static function (mixed $nilai, string $cadangan = ''): string {
        $teks = trim((string) ($nilai ?? ''));
        if (preg_match('/^(\d{4})(?:\/\d{4})?$/', $teks, $cocok)) {
            return $cocok[1];
        }

        return $cadangan;
    };

    $jenisAwal = old('jenis', \App\Models\CutiMahasiswa::JENIS_CUTI_MANDIRI);
    $semesterAwal = old('semester_mulai', $semesterDefault);
    $durasiAwal = (string) old('durasi_semester', '1');
    if (! in_array($durasiAwal, ['1', '2'], true)) {
        $durasiAwal = '1';
    }
    $tahunMulaiAwal = $ekstrakTahunAwal(old('tahun_akademik_mulai'), $tahunMulaiDefault);
    $tahunAktifDefaultForm = $jenisAwal === \App\Models\CutiMahasiswa::JENIS_AKTIF_KEMBALI
        ? $tahunMulaiDefault
        : $tahunAktifDefault;
    $tahunAktifAwal = $ekstrakTahunAwal(old('tahun_akademik_aktif'), $tahunAktifDefaultForm);
    $tahunAktifManualAwal = old('tahun_akademik_aktif') !== null && trim((string) old('tahun_akademik_aktif')) !== '';

    $adaFilterTabel = collect(request()->query())
        ->except(['page'])
        ->filter(fn ($v) => $v !== null && $v !== '')
        ->isNotEmpty();

    $opsiProdiFilter = ['' => 'Semua program studi'];
    foreach ($daftarProdi as $prodi) {
        $opsiProdiFilter[(string) $prodi->id] = $prodi->nama;
    }

    $opsiAngkatanFilter = ['' => 'Semua angkatan'];
    foreach ($daftarAngkatan as $tahunAngkatan) {
        $opsiAngkatanFilter[(string) $tahunAngkatan] = 'Angkatan '.$tahunAngkatan;
    }

    $konfigFormManual = [
        'endpointMahasiswa' => $bisaKelola ? route('dasbor.cuti-akademik.mahasiswa') : '',
        'mahasiswaAwal' => $mahasiswaAwal,
        'totalMahasiswaAwal' => $totalMahasiswaTerdaftar,
        'selectedUserId' => (string) old('user_id', ''),
        'jenis' => $jenisAwal,
        'semesterMulai' => $semesterAwal,
        'tahunMulaiAwal' => $tahunMulaiAwal,
        'durasiSemester' => $durasiAwal,
        'tahunAktifAwal' => $tahunAktifAwal,
        'tahunAktifManual' => $tahunAktifManualAwal,
        'tahunPeriodeAktif' => $tahunMulaiDefault,
        'semesterPeriodeAktif' => $semesterDefault,
        'biayaCutiDefault' => (int) ($biayaCutiDefault ?? 500000),
        'biayaCutiPerProdi' => $biayaCutiPerProdi ?? [],
        'nominalBiayaAwal' => old('nominal_biaya_cuti') !== null ? (string) old('nominal_biaya_cuti') : '',
    ];
@endphp

<x-layouts.app>
    <x-slot:title>Cuti Akademik - {{ $namaPeranAktif }} FRS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Cuti Akademik']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Cuti Akademik"
            :deskripsi="$bisaKelola
                ? 'Kelola dan pantau pencatatan cuti mandiri, dicutikan kampus, serta pengaktifan kembali mahasiswa.'
                : 'Pantau daftar mahasiswa yang sedang cuti akademik, dicutikan kampus, maupun yang telah aktif kembali.'"
        />

        @if (session('status'))
            <x-alert tipe="sukses" judul="Berhasil">{{ session('status') }}</x-alert>
        @endif

        @if ($errors->any())
            <x-alert tipe="bahaya" judul="Periksa Kembali Isian">
                Terdapat isian yang belum sesuai. Periksa kolom yang ditandai merah di bawah ini.
            </x-alert>
        @endif

        @if (! $bisaKelola)
            <x-alert tipe="info" judul="Mode Hanya Lihat">
                Anda masuk sebagai {{ $namaPeranAktif }} dengan akses pemantauan. Pencatatan manual dilakukan oleh Super Admin, Admin Fakultas, atau Dekan.
            </x-alert>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-kartu-statistik
                judul="Sedang Cuti"
                :nilai="(string) $totalBerlangsung"
                satuan="Mahasiswa"
                keterangan="Total cuti berlangsung"
            />
            <x-kartu-statistik
                judul="Dicutikan Kampus"
                :nilai="(string) $totalDicutikanKampus"
                satuan="Mahasiswa"
                keterangan="Berstatus berlangsung"
            />
            <x-kartu-statistik
                judul="Catatan Selesai"
                :nilai="(string) $totalSelesai"
                satuan="Entri"
                keterangan="Termasuk aktif kembali"
            />
        </div>

        @if ($bisaKelola)
            <div
                x-data="formCutiManual(@js($konfigFormManual))"
                class="bg-surface rounded-2xl border border-slate-warm p-5 sm:p-6 shadow-xs space-y-5"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-subtle">
                    <div>
                        <h2 class="text-base font-bold text-carbon">Tambah Pencatatan Manual</h2>
                        <p class="text-xs text-carbon-muted mt-0.5">
                            @if ($periodeAktif)
                                Periode akademik aktif: <span class="font-semibold text-carbon">{{ $periodeAktif->nama }}</span> (terisi otomatis dan dapat disesuaikan).
                            @else
                                Semester dan tahun akademik terisi otomatis serta dapat disesuaikan bila diperlukan.
                            @endif
                        </p>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('dasbor.cuti-akademik.store') }}"
                    enctype="multipart/form-data"
                    @submit="sedangSimpan = true"
                    class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs"
                >
                    @csrf

                    {{-- Blok Penyaring & Pemilih Mahasiswa --}}
                    <div class="md:col-span-2 rounded-xl border border-slate-subtle bg-carrara/50 p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold text-carbon">Cari &amp; Pilih Mahasiswa</span>
                                <span class="ml-2 inline-flex items-center rounded-full bg-surface border border-slate-warm px-2 py-0.5 text-[11px] font-semibold text-carbon-muted tabular-nums">
                                    <span x-show="!sedangMemuat" x-text="ringkasanJumlah()">Menampilkan {{ count($mahasiswaAwal) }} dari {{ $totalMahasiswaTerdaftar }} mahasiswa</span>
                                    <span x-show="sedangMemuat" x-cloak>Memuat daftar mahasiswa...</span>
                                </span>
                            </div>

                            <label class="inline-flex items-center gap-2 text-xs font-medium text-carbon-body cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    x-model="hanyaSedangCuti"
                                    @change="muatMahasiswa()"
                                    class="h-4 w-4 rounded border-slate-warm text-milano focus:ring-milano"
                                >
                                <span>Hanya tampilkan yang sedang cuti</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="filter-manual-prodi" class="block text-[11px] font-semibold text-carbon-muted mb-1">
                                    Filter Program Studi
                                </label>
                                <select
                                    id="filter-manual-prodi"
                                    x-model="filterProdi"
                                    @change="muatMahasiswa()"
                                    class="w-full min-h-[42px] rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                                >
                                    <option value="">Semua program studi</option>
                                    @foreach ($daftarProdi as $prodi)
                                        <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="filter-manual-angkatan" class="block text-[11px] font-semibold text-carbon-muted mb-1">
                                    Filter Angkatan / Tahun Masuk
                                </label>
                                <select
                                    id="filter-manual-angkatan"
                                    x-model="filterAngkatan"
                                    @change="muatMahasiswa()"
                                    class="w-full min-h-[42px] rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                                >
                                    <option value="">Semua angkatan</option>
                                    @foreach ($daftarAngkatan as $tahunAngkatan)
                                        <option value="{{ $tahunAngkatan }}">Angkatan {{ $tahunAngkatan }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="filter-manual-cari" class="block text-[11px] font-semibold text-carbon-muted mb-1">
                                    Cari Nama / NIM
                                </label>
                                <input
                                    id="filter-manual-cari"
                                    type="search"
                                    x-model="filterCari"
                                    @input="jadwalkanMuatMahasiswa()"
                                    placeholder="Ketik nama atau NIM..."
                                    autocomplete="off"
                                    class="w-full min-h-[42px] rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon placeholder:text-carbon-muted focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                                >
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="cuti-user-id" class="font-semibold text-carbon">
                                    Mahasiswa <span class="text-milano" aria-hidden="true">*</span>
                                </label>
                                <button
                                    type="button"
                                    x-show="adaFilterAktif()"
                                    x-cloak
                                    @click="resetFilterMahasiswa()"
                                    class="text-[11px] font-semibold text-milano hover:underline cursor-pointer"
                                >
                                    Reset filter mahasiswa
                                </button>
                            </div>
                            <select
                                id="cuti-user-id"
                                name="user_id"
                                x-ref="selectMahasiswa"
                                x-model="selectedUserId"
                                @change="pilihMahasiswaDariSelect()"
                                required
                                @error('user_id') aria-invalid="true" @enderror
                                class="w-full min-h-[44px] rounded-xl border @error('user_id') border-milano bg-milano-subtle/30 @else border-slate-warm bg-surface @enderror px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                            >
                                <option value="">Pilih mahasiswa...</option>
                                @foreach ($mahasiswaAwal as $mhs)
                                    @php
                                        $detailMhs = collect([
                                            $mhs['prodi_nama'] ?? null,
                                            ! empty($mhs['angkatan']) ? 'Angkatan '.$mhs['angkatan'] : null,
                                        ])->filter()->implode(' · ');
                                        $tidakBisaDipilihCuti = $jenisAwal !== \App\Models\CutiMahasiswa::JENIS_AKTIF_KEMBALI && ! empty($mhs['sedang_cuti']);
                                    @endphp
                                    <option
                                        value="{{ $mhs['id'] }}"
                                        @selected((string) old('user_id') === (string) $mhs['id'])
                                        @disabled($tidakBisaDipilihCuti)
                                    >
                                        {{ $mhs['nama'] }}@if(! empty($mhs['nim'])) ({{ $mhs['nim'] }})@endif @if($detailMhs !== '') — {{ $detailMhs }}@endif @if($tidakBisaDipilihCuti) [Sedang Cuti — Tidak Dapat Dicutikan Lagi]@elseif(! empty($mhs['sedang_cuti'])) [Sedang Cuti]@endif
                                    </option>
                                @endforeach
                            </select>

                            <template x-if="galatMuat">
                                <p class="text-[11px] text-milano" x-text="galatMuat"></p>
                            </template>

                            @error('user_id')
                                <p class="text-[11px] text-milano">{{ $message }}</p>
                            @enderror

                            <template x-if="mahasiswaTerpilih()">
                                <div class="rounded-xl border border-slate-subtle bg-surface px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs text-carbon-body">
                                        <span class="font-semibold text-carbon" x-text="mahasiswaTerpilih().nama"></span>
                                        <template x-if="mahasiswaTerpilih().nim">
                                            <span class="ml-1.5 font-mono text-[11px] text-carbon-muted" x-text="mahasiswaTerpilih().nim"></span>
                                        </template>
                                        <template x-if="mahasiswaTerpilih().prodi_nama || mahasiswaTerpilih().angkatan">
                                            <span class="ml-1.5 text-[11px] text-carbon-muted" x-text="'• ' + [mahasiswaTerpilih().prodi_nama, mahasiswaTerpilih().angkatan ? 'Angkatan ' + mahasiswaTerpilih().angkatan : null].filter(Boolean).join(' · ')"></span>
                                        </template>
                                    </div>
                                    <template x-if="mahasiswaTerpilih().sedang_cuti && mahasiswaTerpilih().info_cuti">
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-status-warning-border bg-status-warning-bg px-2.5 py-0.5 text-[11px] font-semibold text-status-warning">
                                            <span class="h-1.5 w-1.5 rounded-full bg-status-warning" aria-hidden="true"></span>
                                            <span x-text="'Sedang ' + mahasiswaTerpilih().info_cuti.jenis_label + (mahasiswaTerpilih().info_cuti.tahun_akademik_mulai ? ' (' + [mahasiswaTerpilih().info_cuti.semester_mulai, mahasiswaTerpilih().info_cuti.tahun_akademik_mulai].filter(Boolean).join(' ') + ')' : '') + (mahasiswaTerpilih().info_cuti.nomor_tiket ? ' · ' + mahasiswaTerpilih().info_cuti.nomor_tiket : '')"></span>
                                        </span>
                                    </template>
                                </div>
                            </template>

                            <template x-if="mahasiswaDiblokirCuti()">
                                <div role="alert" class="rounded-xl border border-status-danger-border bg-status-danger-bg px-3.5 py-2.5 text-xs text-milano font-medium">
                                    Mahasiswa ini sudah berstatus sedang cuti berlangsung dan tidak dapat dicutikan ganda. Ubah jenis pencatatan ke <span class="font-bold">Aktif Akademik Kembali</span> terlebih dahulu bila mahasiswa akan diaktifkan.
                                </div>
                            </template>

                            <template x-if="mahasiswaDiblokirAktifKembali()">
                                <div role="alert" class="rounded-xl border border-status-danger-border bg-status-danger-bg px-3.5 py-2.5 text-xs text-milano font-medium">
                                    Mahasiswa ini tidak sedang tercatat cuti akademik sehingga tidak dapat dicatat <span class="font-bold">Aktif Akademik Kembali</span>.
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Jenis Pencatatan --}}
                    <div :class="jenis === 'aktif_kembali' ? 'md:col-span-1' : ''">
                        <label for="cuti-jenis" class="font-semibold text-carbon block mb-1">
                            Jenis Pencatatan <span class="text-milano" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="cuti-jenis"
                            name="jenis"
                            x-model="jenis"
                            @change="ubahJenis()"
                            required
                            @error('jenis') aria-invalid="true" @enderror
                            class="w-full min-h-[44px] rounded-xl border @error('jenis') border-milano bg-milano-subtle/30 @else border-slate-warm bg-surface @enderror px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                        >
                            <option value="cuti_mandiri">Cuti Mandiri</option>
                            <option value="dicutikan_kampus">Dicutikan Kampus</option>
                            <option value="aktif_kembali">Aktif Akademik Kembali</option>
                        </select>
                        @error('jenis')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    {{-- Durasi Cuti (khusus Cuti Mandiri / Dicutikan Kampus, dibatasi 1-2 semester) --}}
                    <div x-show="jenis !== 'aktif_kembali'">
                        <label for="cuti-durasi" class="font-semibold text-carbon block mb-1">
                            Durasi Cuti <span class="text-milano" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="cuti-durasi"
                            name="durasi_semester"
                            x-model="durasiSemester"
                            @change="sinkronkanTahunAktifOtomatis()"
                            :disabled="jenis === 'aktif_kembali'"
                            :required="jenis !== 'aktif_kembali'"
                            @error('durasi_semester') aria-invalid="true" @enderror
                            class="w-full min-h-[44px] rounded-xl border @error('durasi_semester') border-milano bg-milano-subtle/30 @else border-slate-warm bg-surface @enderror px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                        >
                            <option value="1">1 Semester</option>
                            <option value="2">2 Semester</option>
                        </select>
                        <p class="mt-1 text-[11px] text-carbon-muted">Durasi cuti dibatasi maksimal 2 semester.</p>
                        @error('durasi_semester')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    {{-- Semester Mulai (otomatis dari periode aktif, pilihan Ganjil / Genap) --}}
                    <div x-show="jenis !== 'aktif_kembali'">
                        <label for="cuti-semester-mulai" class="font-semibold text-carbon block mb-1">
                            Semester Mulai <span class="text-milano" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="cuti-semester-mulai"
                            name="semester_mulai"
                            x-model="semesterMulai"
                            @change="sinkronkanTahunAktifOtomatis()"
                            :disabled="jenis === 'aktif_kembali'"
                            :required="jenis !== 'aktif_kembali'"
                            @error('semester_mulai') aria-invalid="true" @enderror
                            class="w-full min-h-[44px] rounded-xl border @error('semester_mulai') border-milano bg-milano-subtle/30 @else border-slate-warm bg-surface @enderror px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                        >
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                        <p class="mt-1 text-[11px] text-carbon-muted">Otomatis mengikuti semester periode aktif dan dapat diubah.</p>
                        @error('semester_mulai')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    {{-- Tahun Akademik Mulai (4 digit + / YYYY+1 otomatis seperti formulir pengajuan) --}}
                    <div x-show="jenis !== 'aktif_kembali'">
                        <label for="cuti-tahun-mulai-awal" class="font-semibold text-carbon block mb-1">
                            Tahun Akademik Mulai <span class="text-milano" aria-hidden="true">*</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                id="cuti-tahun-mulai-awal"
                                type="text"
                                inputmode="numeric"
                                maxlength="4"
                                pattern="[0-9]{4}"
                                autocomplete="off"
                                x-model="tahunMulaiAwal"
                                :disabled="jenis === 'aktif_kembali'"
                                :required="jenis !== 'aktif_kembali'"
                                placeholder="Contoh: 2026"
                                @keydown="blokirNonAngkaBulat($event)"
                                @input="perbaruiTahunMulai($el.value)"
                                @error('tahun_akademik_mulai') aria-invalid="true" @enderror
                                class="w-full min-h-[44px] rounded-xl border @error('tahun_akademik_mulai') border-milano bg-milano-subtle/30 @else border-slate-warm bg-surface @enderror px-3.5 py-2 text-xs font-mono text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                            >
                            <span
                                class="shrink-0 min-h-[44px] inline-flex items-center px-3.5 rounded-xl border border-slate-warm bg-carrara/80 text-xs font-mono font-semibold text-carbon-body tabular-nums"
                                x-text="akhiranTahun(tahunMulaiAwal)"
                            >/ {{ ctype_digit($tahunMulaiAwal) ? ((int) $tahunMulaiAwal + 1) : '----' }}</span>
                        </div>
                        <input
                            type="hidden"
                            name="tahun_akademik_mulai"
                            :disabled="jenis === 'aktif_kembali'"
                            :value="formatTahunPenuh(tahunMulaiAwal)"
                        >
                        <p class="mt-1 text-[11px] text-carbon-muted">Masukkan 4 digit tahun mulai (contoh: 2026 untuk 2026/2027).</p>
                        @error('tahun_akademik_mulai')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    {{-- Tahun Akademik Aktif Kembali (4 digit + / YYYY+1 + kalkulasi otomatis) --}}
                    <div :class="jenis === 'aktif_kembali' ? 'md:col-span-1' : 'md:col-span-2'">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="cuti-tahun-aktif-awal" class="font-semibold text-carbon">
                                <span x-text="jenis === 'aktif_kembali' ? 'Tahun Akademik Aktif Kembali' : 'Perkiraan Tahun Akademik Aktif Kembali'">Perkiraan Tahun Akademik Aktif Kembali</span>
                                <span x-show="jenis === 'aktif_kembali'" x-cloak class="text-milano" aria-hidden="true">*</span>
                            </label>
                            <button
                                type="button"
                                x-show="tahunAktifManual"
                                x-cloak
                                @click="hitungUlangTahunAktif()"
                                class="text-[11px] font-semibold text-status-info hover:underline cursor-pointer"
                            >
                                Hitung otomatis kembali
                            </button>
                        </div>
                        <div class="flex items-center gap-2" :class="jenis === 'aktif_kembali' ? '' : 'max-w-md'">
                            <input
                                id="cuti-tahun-aktif-awal"
                                type="text"
                                inputmode="numeric"
                                maxlength="4"
                                pattern="[0-9]{4}"
                                autocomplete="off"
                                x-model="tahunAktifAwal"
                                :required="jenis === 'aktif_kembali'"
                                placeholder="Contoh: 2026"
                                @keydown="blokirNonAngkaBulat($event)"
                                @input="perbaruiTahunAktif($el.value)"
                                @error('tahun_akademik_aktif') aria-invalid="true" @enderror
                                class="w-full min-h-[44px] rounded-xl border @error('tahun_akademik_aktif') border-milano bg-milano-subtle/30 @else border-slate-warm bg-surface @enderror px-3.5 py-2 text-xs font-mono text-carbon focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                            >
                            <span
                                class="shrink-0 min-h-[44px] inline-flex items-center px-3.5 rounded-xl border border-slate-warm bg-carrara/80 text-xs font-mono font-semibold text-carbon-body tabular-nums"
                                x-text="akhiranTahun(tahunAktifAwal)"
                            >/ {{ ctype_digit($tahunAktifAwal) ? ((int) $tahunAktifAwal + 1) : '----' }}</span>
                        </div>
                        <input type="hidden" name="tahun_akademik_aktif" :value="formatTahunPenuh(tahunAktifAwal)">
                        <p class="mt-1 text-[11px] text-carbon-muted" x-text="keteranganTahunAktif()">
                            Dihitung otomatis dari semester mulai, tahun mulai, dan durasi cuti (dapat diubah manual).
                        </p>
                        @error('tahun_akademik_aktif')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    {{-- Nominal Biaya Cuti Otomatis (khusus Dicutikan Kampus) --}}
                    <div x-show="jenis === 'dicutikan_kampus'" x-cloak class="md:col-span-2 rounded-xl border border-status-warning-border bg-status-warning-bg/60 p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="cuti-nominal-biaya" class="font-bold text-carbon">
                                Tagihan Biaya Registrasi Cuti Otomatis (Rp)
                            </label>
                            <span class="rounded-full border border-status-warning-border bg-surface px-2.5 py-0.5 text-xs font-semibold text-status-warning">
                                Terbit Otomatis ke Tagihan Mahasiswa
                            </span>
                        </div>
                        <input
                            id="cuti-nominal-biaya"
                            type="text"
                            inputmode="numeric"
                            name="nominal_biaya_cuti"
                            x-model="nominalBiayaCuti"
                            @input="nominalBiayaManual = true"
                            placeholder="Otomatis sesuai tarif Prodi × durasi"
                            class="w-full max-w-xs min-h-[44px] rounded-xl border border-slate-warm bg-surface px-3.5 py-2 text-xs font-mono text-carbon tabular-nums focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                        >
                        <p class="text-xs text-carbon-body" x-text="keteranganBiayaCuti()">
                            Saat pencatatan Dicutikan Kampus disimpan, tagihan biaya registrasi cuti otomatis diterbitkan ke menu Tagihan mahasiswa sesuai tarif Program Studi dikalikan durasi semester.
                        </p>
                        @error('nominal_biaya_cuti')<p class="text-xs text-status-danger">{{ $message }}</p>@enderror
                    </div>

                    {{-- Unggah SK Cuti / Surat Dicutikan (Opsional) --}}
                    <div x-show="jenis !== 'aktif_kembali'" class="md:col-span-2">
                        <label for="cuti-berkas-sk" class="font-semibold text-carbon block mb-1">
                            Berkas SK Cuti / Surat Dicutikan Resmi (Opsional)
                        </label>
                        <input
                            id="cuti-berkas-sk"
                            type="file"
                            name="berkas_sk"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="w-full min-h-[44px] rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon file:mr-3 file:rounded-lg file:border-0 file:bg-carrara file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-carbon hover:file:bg-chalk"
                        >
                        <p class="mt-1 text-xs text-carbon-muted">
                            Format PDF, JPG, atau PNG (maks. 2 MB). Bila diunggah, dokumen ini otomatis masuk sebagai bukti cuti resmi saat mahasiswa mengajukan Aktif Kuliah Kembali atau Cuti berikutnya.
                        </p>
                        @error('berkas_sk')<p class="mt-1 text-xs text-status-danger">{{ $message }}</p>@enderror
                    </div>

                    {{-- Alasan --}}
                    <div class="md:col-span-2">
                        <label for="cuti-alasan" class="font-semibold text-carbon block mb-1">Alasan (Opsional)</label>
                        <textarea
                            id="cuti-alasan"
                            name="alasan"
                            rows="2"
                            :placeholder="jenis === 'aktif_kembali'
                                ? 'Contoh: Mahasiswa telah melunasi registrasi ulang dan siap mengikuti perkuliahan.'
                                : 'Contoh: Tidak melakukan herregistrasi pada batas waktu yang ditetapkan atau alasan kesehatan.'"
                            class="w-full rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon placeholder:text-carbon-muted focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                        >{{ old('alasan') }}</textarea>
                        @error('alasan')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    {{-- Catatan Internal --}}
                    <div class="md:col-span-2">
                        <label for="cuti-catatan" class="font-semibold text-carbon block mb-1">Catatan Internal (Opsional)</label>
                        <textarea
                            id="cuti-catatan"
                            name="catatan"
                            rows="2"
                            placeholder="Catatan tambahan untuk arsip administrasi fakultas..."
                            class="w-full rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon placeholder:text-carbon-muted focus:outline-none focus:ring-2 focus:ring-milano focus:border-milano"
                        >{{ old('catatan') }}</textarea>
                        @error('catatan')<p class="mt-1 text-[11px] text-milano">{{ $message }}</p>@enderror
                    </div>

                    <div class="md:col-span-2 pt-1">
                        <button
                            type="submit"
                            :disabled="sedangSimpan || mahasiswaDiblokirCuti() || mahasiswaDiblokirAktifKembali()"
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano focus-visible:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <span x-show="!sedangSimpan && !mahasiswaDiblokirCuti() && !mahasiswaDiblokirAktifKembali()">Simpan Pencatatan</span>
                            <span x-show="mahasiswaDiblokirCuti()" x-cloak>Mahasiswa Sudah Sedang Cuti</span>
                            <span x-show="mahasiswaDiblokirAktifKembali()" x-cloak>Mahasiswa Tidak Sedang Cuti</span>
                            <span x-show="sedangSimpan" x-cloak>Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Filter Daftar Catatan Cuti --}}
        <x-filter-bar :action="route('dasbor.cuti-akademik')">
            <x-filter-field
                label="Cari"
                name="q"
                type="search"
                placeholder="Nama, NIM, tahun, atau alasan..."
            />
            <x-filter-field
                label="Program Studi"
                name="prodi_id"
                type="select"
                :options="$opsiProdiFilter"
                autosubmit
            />
            <x-filter-field
                label="Angkatan"
                name="angkatan"
                type="select"
                :options="$opsiAngkatanFilter"
                autosubmit
            />
            <x-filter-field
                label="Jenis"
                name="jenis"
                type="select"
                :options="[
                    '' => 'Semua jenis',
                    'cuti_mandiri' => 'Cuti Mandiri',
                    'dicutikan_kampus' => 'Dicutikan Kampus',
                    'aktif_kembali' => 'Aktif Akademik Kembali',
                ]"
                autosubmit
            />
            <x-filter-field
                label="Status"
                name="status"
                type="select"
                :options="[
                    '' => 'Semua status',
                    'berlangsung' => 'Berlangsung',
                    'selesai' => 'Selesai',
                ]"
                autosubmit
            />
        </x-filter-bar>

        {{-- Tabel Daftar Catatan Cuti --}}
        <div class="bg-surface rounded-2xl border border-slate-warm shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-carbon">
                        Daftar Catatan Cuti
                        <span class="ml-1 font-semibold text-carbon-muted tabular-nums">({{ $daftar->total() }})</span>
                    </h2>
                    <p class="text-[11px] text-carbon-muted mt-0.5">
                        Riwayat cuti mahasiswa yang masuk otomatis dari layanan maupun pencatatan manual.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-carrara text-left text-carbon-body">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Mahasiswa</th>
                            <th class="px-4 py-3 font-semibold">Jenis</th>
                            <th class="px-4 py-3 font-semibold">Periode &amp; Aktif Kembali</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Sumber</th>
                            <th class="px-4 py-3 font-semibold">Dicatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-subtle">
                        @forelse ($daftar as $item)
                            @php
                                $profilMhs = $item->user?->profilMahasiswa;
                                $angkatanTampil = filled($profilMhs?->angkatan)
                                    ? (string) $profilMhs->angkatan
                                    : \App\Models\ProfilMahasiswa::angkatanDariNim($profilMhs?->nim);
                                $varianJenis = match ($item->jenis) {
                                    \App\Models\CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS => 'peringatan',
                                    \App\Models\CutiMahasiswa::JENIS_AKTIF_KEMBALI => 'sukses',
                                    default => 'info',
                                };
                                $varianStatus = $item->status === \App\Models\CutiMahasiswa::STATUS_BERLANGSUNG
                                    ? 'peringatan'
                                    : 'sukses';
                            @endphp
                            <tr class="hover:bg-carrara/40 transition-colors">
                                <td class="px-4 py-3 align-top">
                                    <div class="font-semibold text-carbon">{{ $item->user?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-carbon-muted font-mono mt-0.5">{{ $profilMhs?->nim ?? '-' }}</div>
                                    @if ($profilMhs?->prodi?->nama || $angkatanTampil)
                                        <div class="text-[11px] text-carbon-muted mt-0.5">
                                            {{ collect([$profilMhs?->prodi?->nama, $angkatanTampil ? 'Angkatan '.$angkatanTampil : null])->filter()->implode(' · ') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top whitespace-nowrap">
                                    <x-badge :varian="$varianJenis" ukuran="sm" :label="$item->labelJenis()" />
                                </td>
                                <td class="px-4 py-3 align-top">
                                    @if ($item->jenis === \App\Models\CutiMahasiswa::JENIS_AKTIF_KEMBALI)
                                        <div class="font-semibold text-carbon tabular-nums">
                                            Aktif: {{ $item->tahun_akademik_aktif ?: '-' }}
                                        </div>
                                    @else
                                        <div class="font-semibold text-carbon tabular-nums">
                                            {{ $item->semester_mulai ?: '-' }}
                                            @if ($item->tahun_akademik_mulai)
                                                {{ $item->tahun_akademik_mulai }}
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-carbon-muted mt-0.5 tabular-nums">
                                            Durasi {{ $item->durasi_semester }} semester
                                        </div>
                                        @if ($item->tahun_akademik_aktif)
                                            <div class="text-[11px] text-carbon-muted mt-0.5 tabular-nums">
                                                Aktif kembali: <span class="font-mono font-medium text-carbon-body">{{ $item->tahun_akademik_aktif }}</span>
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top whitespace-nowrap">
                                    <x-badge :varian="$varianStatus" ukuran="sm" :dot="true" :label="$item->labelStatus()" />
                                </td>
                                <td class="px-4 py-3 align-top whitespace-nowrap">
                                    @if ($item->pengajuan && Route::has($ruteDetailPengajuan))
                                        <a
                                            href="{{ route($ruteDetailPengajuan, $item->pengajuan_id) }}"
                                            class="font-mono font-semibold text-status-info hover:underline"
                                        >
                                            {{ $item->pengajuan->nomor_tiket }}
                                        </a>
                                    @elseif ($item->pengajuan)
                                        <span class="font-mono font-semibold text-carbon">{{ $item->pengajuan->nomor_tiket }}</span>
                                    @else
                                        <span class="text-carbon-body">Pencatatan Manual</span>
                                    @endif
                                    @if ($item->berkasSk)
                                        <div class="mt-1">
                                            <a href="{{ route('berkas.lihat', $item->berkasSk->id) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-status-info hover:underline">
                                                Lihat SK Cuti
                                            </a>
                                        </div>
                                    @endif
                                    @if ($item->tagihanMahasiswa)
                                        <div class="mt-1 text-xs text-carbon-muted tabular-nums">
                                            Tagihan: <span class="font-semibold text-carbon">Rp {{ number_format((int) $item->tagihanMahasiswa->nominal_total, 0, ',', '.') }}</span>
                                            ({{ $item->tagihanMahasiswa->status->label() }})
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="text-carbon tabular-nums whitespace-nowrap">
                                        @if ($item->dimulai_pada)
                                            {{ $item->dimulai_pada->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') }} WITA
                                        @else
                                            -
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-carbon-muted mt-0.5">
                                        {{ $item->dicatatOleh?->name ?? 'Sistem' }}
                                    </div>
                                    @if ($item->alasan)
                                        <div class="text-[11px] text-carbon-body mt-1 max-w-xs line-clamp-2" title="{{ $item->alasan }}">
                                            {{ $item->alasan }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center">
                                    <div class="max-w-md mx-auto space-y-2">
                                        <p class="text-sm font-semibold text-carbon">
                                            {{ $adaFilterTabel ? 'Tidak ada catatan yang cocok dengan filter.' : 'Belum ada pencatatan cuti akademik.' }}
                                        </p>
                                        <p class="text-xs text-carbon-muted">
                                            {{ $adaFilterTabel
                                                ? 'Coba ubah kata kunci, program studi, angkatan, atau bersihkan filter untuk melihat seluruh catatan.'
                                                : 'Catatan akan muncul otomatis saat pengajuan cuti atau aktif kembali disetujui, atau melalui formulir pencatatan manual.' }}
                                        </p>
                                        @if ($adaFilterTabel)
                                            <div class="pt-1">
                                                <a
                                                    href="{{ route('dasbor.cuti-akademik') }}"
                                                    class="inline-flex min-h-[40px] items-center justify-center rounded-xl border border-slate-warm bg-surface px-4 py-2 text-xs font-semibold text-carbon hover:bg-chalk transition-colors"
                                                >
                                                    Bersihkan Semua Filter
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftar->hasPages())
                <div class="px-4 py-3 border-t border-slate-subtle">{{ $daftar->links() }}</div>
            @endif
        </div>
    </div>

    @if ($bisaKelola)
        @once
            <script>
                window.formCutiManual = function (konfig) {
                    return {
                        endpointMahasiswa: konfig.endpointMahasiswa || '',
                        mahasiswaList: Array.isArray(konfig.mahasiswaAwal) ? konfig.mahasiswaAwal : [],
                        totalMahasiswa: Number(konfig.totalMahasiswaAwal || 0),
                        selectedUserId: String(konfig.selectedUserId || ''),
                        selectedSnapshot: null,
                        filterProdi: '',
                        filterAngkatan: '',
                        filterCari: '',
                        hanyaSedangCuti: konfig.jenis === 'aktif_kembali',
                        sedangMemuat: false,
                        galatMuat: '',
                        debounceTimer: null,
                        abortController: null,
                        jenis: konfig.jenis || 'cuti_mandiri',
                        semesterMulai: konfig.semesterMulai || 'Ganjil',
                        tahunMulaiAwal: String(konfig.tahunMulaiAwal || ''),
                        durasiSemester: String(konfig.durasiSemester || '1'),
                        tahunAktifAwal: String(konfig.tahunAktifAwal || ''),
                        tahunAktifManual: Boolean(konfig.tahunAktifManual),
                        tahunPeriodeAktif: String(konfig.tahunPeriodeAktif || ''),
                        semesterPeriodeAktif: String(konfig.semesterPeriodeAktif || 'Ganjil'),
                        biayaCutiDefault: Number(konfig.biayaCutiDefault || 500000),
                        biayaCutiPerProdi: konfig.biayaCutiPerProdi || {},
                        nominalBiayaCuti: String(konfig.nominalBiayaAwal || ''),
                        nominalBiayaManual: String(konfig.nominalBiayaAwal || '') !== '',
                        sedangSimpan: false,

                        init() {
                            if (this.selectedUserId) {
                                this.selectedSnapshot = this.mahasiswaList.find((m) => String(m.id) === this.selectedUserId) || null;
                            }
                            if (!this.tahunAktifManual) {
                                this.sinkronkanTahunAktifOtomatis(true);
                            }
                            if (!this.nominalBiayaManual) {
                                this.sinkronkanBiayaCutiOtomatis();
                            }
                            if (this.hanyaSedangCuti) {
                                this.muatMahasiswa();
                            }
                        },

                        adaFilterAktif() {
                            return Boolean(this.filterProdi || this.filterAngkatan || this.filterCari.trim() || this.hanyaSedangCuti);
                        },

                        ringkasanJumlah() {
                            const tampil = this.mahasiswaList.length;
                            if (this.totalMahasiswa === 0) {
                                return '0 mahasiswa ditemukan';
                            }
                            if (tampil < this.totalMahasiswa) {
                                return `Menampilkan ${tampil} dari ${this.totalMahasiswa} mahasiswa`;
                            }

                            return `${this.totalMahasiswa} mahasiswa ditemukan`;
                        },

                        mahasiswaTerpilih() {
                            if (!this.selectedUserId) {
                                return null;
                            }

                            return this.mahasiswaList.find((m) => String(m.id) === String(this.selectedUserId))
                                || (this.selectedSnapshot && String(this.selectedSnapshot.id) === String(this.selectedUserId) ? this.selectedSnapshot : null);
                        },

                        mahasiswaDiblokirCuti() {
                            const mhs = this.mahasiswaTerpilih();

                            return this.jenis !== 'aktif_kembali' && Boolean(mhs && mhs.sedang_cuti);
                        },

                        mahasiswaDiblokirAktifKembali() {
                            const mhs = this.mahasiswaTerpilih();

                            return this.jenis === 'aktif_kembali' && Boolean(mhs && !mhs.sedang_cuti);
                        },

                        pilihMahasiswaDariSelect() {
                            const cocok = this.mahasiswaList.find((m) => String(m.id) === String(this.selectedUserId));
                            this.selectedSnapshot = cocok || null;
                            if (!this.nominalBiayaManual) {
                                this.sinkronkanBiayaCutiOtomatis();
                            }
                        },

                        tarifCutiProdiTerpilih() {
                            const mhs = this.mahasiswaTerpilih();
                            const prodiId = mhs && mhs.prodi_id ? String(mhs.prodi_id) : '';
                            const tarif = prodiId && this.biayaCutiPerProdi[prodiId]
                                ? Number(this.biayaCutiPerProdi[prodiId])
                                : this.biayaCutiDefault;

                            return Number.isFinite(tarif) && tarif > 0 ? tarif : this.biayaCutiDefault;
                        },

                        sinkronkanBiayaCutiOtomatis() {
                            const durasi = Math.max(1, Math.min(2, Number(this.durasiSemester || 1)));
                            this.nominalBiayaCuti = String(this.tarifCutiProdiTerpilih() * durasi);
                        },

                        keteranganBiayaCuti() {
                            const mhs = this.mahasiswaTerpilih();
                            const durasi = Math.max(1, Math.min(2, Number(this.durasiSemester || 1)));
                            const tarif = this.tarifCutiProdiTerpilih();
                            const total = tarif * durasi;
                            const formatRp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
                            const infoProdi = mhs && mhs.prodi_nama ? `Prodi ${mhs.prodi_nama}` : 'tarif bawaan';

                            return `Tagihan otomatis diterbitkan ke menu Tagihan mahasiswa (${infoProdi}: ${durasi} semester × ${formatRp(tarif)} = ${formatRp(total)}). Kosongkan untuk memakai tarif Prodi otomatis.`;
                        },

                        jadwalkanMuatMahasiswa() {
                            clearTimeout(this.debounceTimer);
                            this.debounceTimer = setTimeout(() => this.muatMahasiswa(), 250);
                        },

                        resetFilterMahasiswa() {
                            this.filterProdi = '';
                            this.filterAngkatan = '';
                            this.filterCari = '';
                            this.hanyaSedangCuti = false;
                            this.muatMahasiswa();
                        },

                        async muatMahasiswa() {
                            if (!this.endpointMahasiswa) {
                                return;
                            }

                            if (this.abortController) {
                                this.abortController.abort();
                            }
                            this.abortController = new AbortController();
                            this.sedangMemuat = true;
                            this.galatMuat = '';

                            const params = new URLSearchParams();
                            if (this.filterProdi) {
                                params.set('prodi_id', this.filterProdi);
                            }
                            if (this.filterAngkatan) {
                                params.set('angkatan', this.filterAngkatan);
                            }
                            if (this.filterCari.trim() !== '') {
                                params.set('q', this.filterCari.trim());
                            }
                            if (this.hanyaSedangCuti) {
                                params.set('hanya_sedang_cuti', '1');
                            }

                            try {
                                const respon = await fetch(`${this.endpointMahasiswa}?${params.toString()}`, {
                                    headers: { Accept: 'application/json' },
                                    signal: this.abortController.signal,
                                });
                                if (!respon.ok) {
                                    throw new Error('Gagal memuat daftar mahasiswa.');
                                }

                                const payload = await respon.json();
                                this.mahasiswaList = Array.isArray(payload.data) ? payload.data : [];
                                this.totalMahasiswa = Number(payload.total || 0);
                                this.renderOpsiSelect();
                            } catch (err) {
                                if (err && err.name === 'AbortError') {
                                    return;
                                }
                                this.galatMuat = 'Gagal memuat daftar mahasiswa. Coba ulangi beberapa saat lagi.';
                            } finally {
                                this.sedangMemuat = false;
                            }
                        },

                        renderOpsiSelect() {
                            const select = this.$refs.selectMahasiswa;
                            if (!select) {
                                return;
                            }

                            const nilaiSebelum = String(this.selectedUserId || '');
                            select.innerHTML = '';

                            const opsiKosong = document.createElement('option');
                            opsiKosong.value = '';
                            opsiKosong.textContent = this.mahasiswaList.length > 0
                                ? 'Pilih mahasiswa...'
                                : 'Tidak ada mahasiswa yang cocok dengan filter';
                            select.appendChild(opsiKosong);

                            const modeCutiBaru = this.jenis !== 'aktif_kembali';
                            let masihAda = false;
                            for (const mhs of this.mahasiswaList) {
                                const opt = document.createElement('option');
                                opt.value = String(mhs.id);

                                const meta = [mhs.prodi_nama, mhs.angkatan ? `Angkatan ${mhs.angkatan}` : null]
                                    .filter(Boolean)
                                    .join(' · ');
                                let label = mhs.nama;
                                if (mhs.nim) {
                                    label += ` (${mhs.nim})`;
                                }
                                if (meta) {
                                    label += ` — ${meta}`;
                                }
                                if (mhs.sedang_cuti) {
                                    label += modeCutiBaru
                                        ? ' [Sedang Cuti — Tidak Dapat Dicutikan Lagi]'
                                        : ' [Sedang Cuti]';
                                    if (modeCutiBaru) {
                                        opt.disabled = true;
                                    }
                                }
                                opt.textContent = label;

                                if (String(mhs.id) === nilaiSebelum && !opt.disabled) {
                                    opt.selected = true;
                                    masihAda = true;
                                    this.selectedSnapshot = mhs;
                                }

                                select.appendChild(opt);
                            }

                            if (!masihAda && nilaiSebelum !== '' && this.selectedSnapshot && !(modeCutiBaru && this.selectedSnapshot.sedang_cuti)) {
                                const optTetap = document.createElement('option');
                                optTetap.value = String(this.selectedSnapshot.id);
                                optTetap.textContent = `${this.selectedSnapshot.nama}${this.selectedSnapshot.nim ? ` (${this.selectedSnapshot.nim})` : ''} [Terpilih]`;
                                optTetap.selected = true;
                                select.appendChild(optTetap);
                                masihAda = true;
                            }

                            if (!masihAda) {
                                this.selectedSnapshot = null;
                            }

                            select.value = masihAda ? nilaiSebelum : '';
                            this.selectedUserId = select.value;
                        },

                        ubahJenis() {
                            this.tahunAktifManual = false;
                            this.sinkronkanTahunAktifOtomatis(true);

                            const targetHanyaCuti = this.jenis === 'aktif_kembali';
                            if (this.hanyaSedangCuti !== targetHanyaCuti) {
                                this.hanyaSedangCuti = targetHanyaCuti;
                                this.muatMahasiswa();
                            } else {
                                this.renderOpsiSelect();
                            }
                        },

                        blokirNonAngkaBulat(event) {
                            if (
                                event.ctrlKey
                                || event.metaKey
                                || event.altKey
                                || ['Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)
                            ) {
                                return;
                            }

                            if (!/^\d$/.test(event.key)) {
                                event.preventDefault();
                            }
                        },

                        akhiranTahun(tahunAwal) {
                            return /^\d{4}$/.test(String(tahunAwal || ''))
                                ? `/ ${Number(tahunAwal) + 1}`
                                : '/ ----';
                        },

                        formatTahunPenuh(tahunAwal) {
                            const bersih = String(tahunAwal || '').replace(/\D/g, '').slice(0, 4);
                            if (/^\d{4}$/.test(bersih)) {
                                return `${bersih}/${Number(bersih) + 1}`;
                            }

                            return bersih;
                        },

                        perbaruiTahunMulai(raw) {
                            this.tahunMulaiAwal = String(raw ?? '').replace(/\D/g, '').slice(0, 4);
                            this.sinkronkanTahunAktifOtomatis();
                        },

                        perbaruiTahunAktif(raw) {
                            this.tahunAktifAwal = String(raw ?? '').replace(/\D/g, '').slice(0, 4);
                            this.tahunAktifManual = true;
                        },

                        hitungPerkiraanAktif() {
                            if (!/^\d{4}$/.test(this.tahunMulaiAwal)) {
                                return null;
                            }

                            const tahunAwal = Number(this.tahunMulaiAwal);
                            const durasi = Math.max(1, Math.min(2, Number(this.durasiSemester || 1)));
                            const offset = this.semesterMulai === 'Genap' ? 1 : 0;
                            const indeksAktif = (tahunAwal * 2) + offset + durasi;
                            const tahunAktifAwal = Math.floor(indeksAktif / 2);
                            const semesterAktif = (indeksAktif % 2) === 0 ? 'Ganjil' : 'Genap';

                            return {
                                semester: semesterAktif,
                                tahunAwal: tahunAktifAwal,
                                tahunPenuh: `${tahunAktifAwal}/${tahunAktifAwal + 1}`,
                            };
                        },

                        sinkronkanTahunAktifOtomatis(paksa = false) {
                            if (!this.nominalBiayaManual) {
                                this.sinkronkanBiayaCutiOtomatis();
                            }

                            if (this.tahunAktifManual && !paksa) {
                                return;
                            }

                            if (this.jenis === 'aktif_kembali') {
                                this.tahunAktifAwal = this.tahunPeriodeAktif;
                                return;
                            }

                            const perkiraan = this.hitungPerkiraanAktif();
                            if (perkiraan) {
                                this.tahunAktifAwal = String(perkiraan.tahunAwal);
                            }
                        },

                        hitungUlangTahunAktif() {
                            this.tahunAktifManual = false;
                            this.sinkronkanTahunAktifOtomatis(true);
                        },

                        keteranganTahunAktif() {
                            if (this.jenis === 'aktif_kembali') {
                                return 'Otomatis mengikuti periode akademik aktif dan menutup status cuti berlangsung mahasiswa.';
                            }

                            const perkiraan = this.hitungPerkiraanAktif();
                            if (!perkiraan) {
                                return 'Masukkan 4 digit tahun mulai untuk menghitung perkiraan aktif kembali secara otomatis.';
                            }

                            if (this.tahunAktifManual) {
                                return `Diisi manual. Perkiraan sistem berdasarkan durasi: ${perkiraan.semester} ${perkiraan.tahunPenuh}.`;
                            }

                            return `Otomatis terhitung: ${perkiraan.semester} ${perkiraan.tahunPenuh} (dapat diubah manual).`;
                        },
                    };
                };
            </script>
        @endonce
    @endif
</x-layouts.app>
