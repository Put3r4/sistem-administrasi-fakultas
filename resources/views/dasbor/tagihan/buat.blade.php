<x-layouts.app>
    <x-slot:title>Buat Tagihan Baru - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan', 'url' => route('dasbor.tagihan.index')],
            ['label' => 'Buat Tagihan Baru']
        ]
    </x-slot:breadcrumbs>

    @php
        $langkahStepper = [
            ['nomor' => 1, 'judul' => 'Info & Prodi', 'deskripsi' => 'Kategori & prodi tujuan'],
            ['nomor' => 2, 'judul' => 'Angkatan & Penerima', 'deskripsi' => 'Batch & individual'],
            ['nomor' => 3, 'judul' => 'Tarif & Rekening', 'deskripsi' => 'Rincian & bank tujuan'],
            ['nomor' => 4, 'judul' => 'Tinjau & Terbitkan', 'deskripsi' => 'Konfirmasi akhir'],
        ];

        $kunciGalat = collect($errors->keys());
        $galatLangkah1 = $errors->hasAny(['kategori', 'periode_akademik_id', 'judul', 'batas_bayar', 'keterangan', 'prodi_ids'])
            || $kunciGalat->contains(fn ($k) => str_starts_with($k, 'prodi_ids.'));
        $galatLangkah2 = $errors->hasAny(['angkatan', 'tambahan_user_ids', 'dikecualikan_user_ids'])
            || $kunciGalat->contains(fn ($k) => str_starts_with($k, 'angkatan.') || str_starts_with($k, 'tambahan_user_ids.'));
        $galatLangkah3 = $errors->has('prodi')
            || $kunciGalat->contains(fn ($k) => str_starts_with($k, 'prodi.'));
        $langkahAwal = $galatLangkah1 ? 1 : ($galatLangkah2 ? 2 : ($galatLangkah3 ? 3 : 1));

        $galatServerMap = collect($errors->getMessages())
            ->map(fn (array $msgs): string => $msgs[0] ?? '')
            ->all();

        $oldProdiMap = old('prodi', []);
        if (! is_array($oldProdiMap)) {
            $oldProdiMap = [];
        }

        $prodiMasterJson = $daftarProdi->map(function ($p) {
            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'kode' => $p->kode,
                'rekening' => $p->rekeningTagihan ? [
                    'nama_bank' => $p->rekeningTagihan->nama_bank,
                    'nomor_rekening' => $p->rekeningTagihan->nomor_rekening,
                    'atas_nama_rekening' => $p->rekeningTagihan->atas_nama_rekening,
                    'catatan_pembayaran' => $p->rekeningTagihan->catatan_pembayaran ?? '',
                ] : null,
                'items_praktikum' => $p->masterItemTagihan
                    ->where('kategori', \App\Enums\KategoriTagihan::Praktikum)
                    ->map(fn ($i) => ['nama_item' => $i->nama_item, 'nominal' => (int) $i->nominal_default])
                    ->values()
                    ->all(),
                'items_skripsi' => $p->masterItemTagihan
                    ->where('kategori', \App\Enums\KategoriTagihan::Skripsi)
                    ->map(fn ($i) => ['nama_item' => $i->nama_item, 'nominal' => (int) $i->nominal_default])
                    ->values()
                    ->all(),
            ];
        })->keyBy('id');

        $konfigurasiTagihan = [
            'langkahAwal' => $langkahAwal,
            'kategori' => old('kategori', 'praktikum'),
            'judul' => old('judul', ''),
            'periodeId' => (string) old('periode_akademik_id', $daftarPeriode->firstWhere('is_active', true)?->id ?? $daftarPeriode->first()?->id ?? ''),
            'batasBayar' => old('batas_bayar', ''),
            'keterangan' => old('keterangan', ''),
            'prodiMaster' => $prodiMasterJson,
            'rekeningFakultas' => $rekeningFakultas,
            'biayaSkripsiDefault' => $biayaSkripsiDefault ?? 500000,
            'angkatanPerProdi' => $angkatanPerProdi ?? [],
            'prodiIds' => array_map('intval', (array) old('prodi_ids', [])),
            'angkatan' => array_map('strval', (array) old('angkatan', [])),
            'tambahanIds' => array_map('intval', (array) old('tambahan_user_ids', [])),
            'kecualiIds' => array_map('intval', (array) old('dikecualikan_user_ids', [])),
            'oldProdi' => (object) $oldProdiMap,
            'galatServer' => (object) $galatServerMap,
            'sudahCoba' => [
                1 => $galatLangkah1,
                2 => $galatLangkah2,
                3 => $galatLangkah3,
            ],
            'urlPratinjau' => route('dasbor.tagihan.pratinjau-penerima'),
            'urlCariMahasiswa' => route('dasbor.tagihan.cari-mahasiswa'),
        ];
    @endphp

    <div
        class="space-y-6"
        x-data="formBuatTagihan({{ Js::from($konfigurasiTagihan) }})"
    >
        <x-judul-halaman
            judul="Buat Tagihan Baru (Praktikum / Skripsi)"
        />

        <!-- Stepper 4 Langkah -->
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] shadow-xs">
            <x-stepper :langkah="$langkahStepper" alpineLangkah="langkah" />
        </div>

        @if($errors->any())
            <x-alert tipe="bahaya" judul="Gagal menerbitkan tagihan. Periksa kembali isian berikut:">
                <ul class="list-disc pl-5 space-y-1 text-xs">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('dasbor.tagihan.store') }}" novalidate @submit="validasiSubmit($event)" class="space-y-6">
            @csrf

            <!-- Hidden array inputs agar selalu terkirim saat submit di langkah 4 -->
            <template x-for="pid in prodiIds" :key="'hp-' + pid">
                <input type="hidden" name="prodi_ids[]" :value="pid">
            </template>
            <template x-for="a in angkatan" :key="'ha-' + a">
                <input type="hidden" name="angkatan[]" :value="a">
            </template>
            <template x-for="tid in tambahanIds" :key="'ht-' + tid">
                <input type="hidden" name="tambahan_user_ids[]" :value="tid">
            </template>
            <template x-for="kid in kecualiIds" :key="'hk-' + kid">
                <input type="hidden" name="dikecualikan_user_ids[]" :value="kid">
            </template>

            <!-- LANGKAH 1: INFO & PRODI -->
            <div x-show="langkah === 1" class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]/60">
                    <div>
                        <h2 class="text-sm font-bold text-[#191919]">Langkah 1: Info &amp; Prodi</h2>
                        <p class="text-xs text-[#66625C] mt-0.5">Tentukan kategori, periode, informasi tagihan, dan program studi penerima.</p>
                    </div>
                    <span class="text-[11px] text-neutral-500">Tanda <span class="text-[#BB080B] font-bold">*</span> wajib diisi</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div :data-field-error="galat('kategori', 1) ? 'true' : 'false'">
                        <label class="block text-xs font-bold text-[#191919] mb-1.5">Kategori Tagihan <span class="text-[#BB080B]">*</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach($daftarKategori as $kat)
                                <label
                                    @click="gantiKategori('{{ $kat->value }}')"
                                    :class="kategori === '{{ $kat->value }}' ? 'border-[#BB080B] bg-[#BB080B]/5 text-[#BB080B]' : 'border-[#C9C5BE] bg-white text-[#191919]'"
                                    class="p-3 rounded-xl border-2 cursor-pointer flex items-center gap-2 text-xs font-bold transition-colors"
                                >
                                    <input type="radio" name="kategori" value="{{ $kat->value }}" x-model="kategori" class="accent-[#BB080B]">
                                    <span>{{ $kat->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p x-show="galat('kategori', 1) !== ''" x-text="galat('kategori', 1)" x-cloak role="alert" class="mt-1.5 text-xs font-medium text-[#BB080B]"></p>
                    </div>

                    <div :data-field-error="galat('periode_akademik_id', 1) ? 'true' : 'false'">
                        <label for="periode_akademik_id" class="block text-xs font-bold text-[#191919] mb-1.5">Periode Akademik <span class="text-[#BB080B]">*</span></label>
                        <select
                            id="periode_akademik_id"
                            name="periode_akademik_id"
                            x-model="periodeId"
                            @change="sentuhField('periode_akademik_id'); ubahField('periode_akademik_id')"
                            :class="galat('periode_akademik_id', 1) !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                            <option value="">-- Pilih Periode Akademik --</option>
                            @foreach($daftarPeriode as $periode)
                                <option value="{{ $periode->id }}">{{ $periode->nama }} {{ $periode->is_active ? '(Aktif)' : '' }}</option>
                            @endforeach
                        </select>
                        <p x-show="galat('periode_akademik_id', 1) !== ''" x-text="galat('periode_akademik_id', 1)" x-cloak role="alert" class="mt-1.5 text-xs font-medium text-[#BB080B]"></p>
                    </div>

                    <div :data-field-error="galat('judul', 1) ? 'true' : 'false'">
                        <label for="judul" class="block text-xs font-bold text-[#191919] mb-1.5">Judul Tagihan <span class="text-[#BB080B]">*</span></label>
                        <input
                            id="judul"
                            type="text"
                            name="judul"
                            x-model="judul"
                            @blur="sentuhField('judul')"
                            @input="ubahField('judul')"
                            placeholder="Contoh: Praktikum Semester Ganjil 2026/2027"
                            :class="galat('judul', 1) !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                        <p x-show="galat('judul', 1) !== ''" x-text="galat('judul', 1)" x-cloak role="alert" class="mt-1.5 text-xs font-medium text-[#BB080B]"></p>
                    </div>

                    <div :data-field-error="galatServer['batas_bayar'] ? 'true' : 'false'">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="batas_bayar" class="block text-xs font-bold text-[#191919]">
                                Batas Akhir Pembayaran <span class="font-normal text-neutral-500">(Opsional)</span>
                            </label>
                            <button
                                type="button"
                                x-show="batasBayar !== ''"
                                x-cloak
                                @click="batasBayar = ''; ubahField('batas_bayar'); $refs.batasBayarInput?._flatpickr?.clear()"
                                class="text-[11px] font-semibold text-[#BB080B] hover:underline cursor-pointer"
                            >
                                Kosongkan
                            </button>
                        </div>
                        <div class="relative rounded-xl shadow-xs">
                            <input
                                id="batas_bayar"
                                x-ref="batasBayarInput"
                                type="text"
                                name="batas_bayar"
                                value="{{ old('batas_bayar', '') }}"
                                placeholder="dd/mm/yyyy (opsional, cth. 20/12/2026)"
                                x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                    ...(batasBayar ? { defaultDate: batasBayar } : {}),
                                    minDate: @js(now('Asia/Makassar')->toDateString()),
                                    onChange: (_d, str) => {
                                        batasBayar = str;
                                        ubahField('batas_bayar');
                                    }
                                })"
                                class="w-full min-h-[44px] px-3.5 py-2.5 pr-10 rounded-xl border {{ $errors->has('batas_bayar') ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white' }} text-xs text-[#191919] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <p x-show="galatServer['batas_bayar']" x-text="galatServer['batas_bayar']" x-cloak role="alert" class="mt-1.5 text-xs font-medium text-[#BB080B]"></p>
                    </div>

                    <div class="sm:col-span-2" :data-field-error="galat('keterangan', 1) ? 'true' : 'false'">
                        <label for="keterangan" class="block text-xs font-bold text-[#191919] mb-1.5">
                            Keterangan / Instruksi Tambahan <span class="font-normal text-neutral-500">(Opsional)</span>
                        </label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            x-model="keterangan"
                            @blur="sentuhField('keterangan')"
                            @input="ubahField('keterangan')"
                            rows="2"
                            placeholder="Catatan atau panduan tambahan untuk mahasiswa penerima tagihan..."
                            :class="galat('keterangan', 1) !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                            class="w-full px-3.5 py-2 rounded-xl border text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                        <p x-show="galat('keterangan', 1) !== ''" x-text="galat('keterangan', 1)" x-cloak role="alert" class="mt-1.5 text-xs font-medium text-[#BB080B]"></p>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#C9C5BE]/60 space-y-2.5" :data-field-error="galat('prodi_ids', 1) ? 'true' : 'false'">
                    <label class="block text-xs font-bold text-[#191919]">Pilih Program Studi yang Diberikan Tagihan <span class="text-[#BB080B]">*</span></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach($daftarProdi as $prodi)
                            <button
                                type="button"
                                @click="toggleProdi({{ $prodi->id }})"
                                :class="prodiIds.includes({{ $prodi->id }}) ? 'border-[#BB080B] bg-[#BB080B]/5 text-[#191919]' : (galat('prodi_ids', 1) !== '' ? 'border-[#BB080B]/60 bg-[#FDE8E8]/10 text-[#403E3B]' : 'border-[#C9C5BE] bg-white text-[#403E3B]')"
                                class="p-3.5 rounded-xl border-2 text-left transition-colors cursor-pointer"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold">{{ $prodi->nama }}</span>
                                    <span x-show="prodiIds.includes({{ $prodi->id }})" class="text-[11px] font-bold text-[#BB080B]">✓ Dipilih</span>
                                </div>
                                <span class="text-[11px] text-[#66625C]">Kode: {{ $prodi->kode }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p x-show="galat('prodi_ids', 1) !== ''" x-text="galat('prodi_ids', 1)" x-cloak role="alert" class="mt-1 text-xs font-medium text-[#BB080B]"></p>
                </div>

                <div class="flex justify-end pt-2 border-t border-[#C9C5BE]/60">
                    <button
                        type="button"
                        @click="lanjut(1)"
                        class="min-h-[42px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors shadow-xs cursor-pointer"
                    >
                        Lanjut: Angkatan &amp; Penerima &rarr;
                    </button>
                </div>
            </div>

            <!-- LANGKAH 2: ANGKATAN & PENERIMA -->
            <div x-show="langkah === 2" x-cloak class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]/60">
                    <div>
                        <h2 class="text-sm font-bold text-[#191919]">
                            Langkah 2: Angkatan &amp; Penerima <span class="text-[#BB080B]">*</span>
                        </h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            x-show="daftarDikecualikan.length > 0"
                            x-cloak
                            class="px-3 py-1.5 rounded-xl bg-[#FEF7E8] text-[#945B00] text-xs font-bold tabular-nums"
                        >
                            Dikecualikan: <span x-text="daftarDikecualikan.length"></span>
                        </span>
                        <span class="px-3 py-1.5 rounded-xl bg-[#EAF5ED] text-[#1E6B37] text-xs font-bold tabular-nums">
                            Total Terpilih: <span x-text="pratinjau.total"></span> Mahasiswa
                        </span>
                    </div>
                </div>

                <!-- Pilihan Batch Angkatan (Dropdown dari data mahasiswa aktif prodi terpilih) -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-[#191919]">
                        Pilih Batch Tahun Angkatan <span class="font-normal text-neutral-500">(Opsional bila menambah mahasiswa individual)</span>
                    </label>
                    <p class="text-[11px] text-[#66625C]">
                        Pilihan tahun mengikuti mahasiswa aktif pada program studi yang dipilih di langkah sebelumnya.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                        <select
                            x-model="angkatanTerpilihDraft"
                            :disabled="daftarAngkatanTersedia.length === 0"
                            class="w-full sm:max-w-xs min-h-[40px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B] disabled:bg-[#F0EDE8] disabled:text-neutral-500"
                        >
                            <option value="">— Pilih tahun angkatan —</option>
                            <template x-for="th in daftarAngkatanTersedia" :key="'opt-angk-' + th">
                                <option :value="th" :disabled="angkatan.includes(th)" x-text="'Angkatan ' + th"></option>
                            </template>
                        </select>
                        <button
                            type="button"
                            @click="tambahAngkatanDariDropdown()"
                            :disabled="daftarAngkatanTersedia.length === 0 || angkatanTerpilihDraft === ''"
                            class="min-h-[40px] px-4 py-2 rounded-xl bg-[#191919] hover:bg-[#403E3B] text-white text-xs font-bold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Tambahkan Tahun
                        </button>
                    </div>
                    <p
                        x-show="prodiIds.length > 0 && daftarAngkatanTersedia.length === 0"
                        x-cloak
                        class="text-[11px] text-[#945B00]"
                    >
                        Belum ada mahasiswa aktif dengan data angkatan pada prodi terpilih.
                    </p>
                    <div class="flex flex-wrap gap-2" x-show="angkatan.length > 0">
                        <template x-for="th in angkatan" :key="'angk-chip-' + th">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#191919] bg-[#191919] text-white text-xs font-bold">
                                <span x-text="'Angkatan ' + th"></span>
                                <button type="button" @click="toggleAngkatan(th)" class="text-white/80 hover:text-white cursor-pointer" title="Hapus angkatan">×</button>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Tambah Mahasiswa Individual Lintas Angkatan -->
                <div class="p-4 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-3">
                    <label class="block text-xs font-bold text-[#191919]">
                        Tambah Mahasiswa Satu per Satu (Individual / Lintas Angkatan) <span class="font-normal text-neutral-500">(Opsional bila memilih batch angkatan)</span>
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            x-model="kataKunciCari"
                            @input.debounce.300ms="cariMahasiswa()"
                            placeholder="Ketik NIM atau nama mahasiswa (minimal 2 karakter)..."
                            class="flex-1 min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                        <button type="button" @click="cariMahasiswa()" class="px-4 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold cursor-pointer">
                            Cari
                        </button>
                    </div>
                    <div x-show="hasilCari.length > 0" class="divide-y divide-[#C9C5BE]/60 rounded-xl border border-[#C9C5BE] bg-white max-h-48 overflow-y-auto">
                        <template x-for="m in hasilCari" :key="'cari-' + m.id">
                            <div class="p-2.5 flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <span class="font-bold text-[#191919]" x-text="m.nama"></span>
                                    <span class="text-[#66625C]" x-text="' (' + m.nim + ' • ' + m.prodi_nama + ' • ' + m.angkatan + ')'"></span>
                                </div>
                                <button type="button" @click="tambahIndividu(m.id)" class="px-2.5 py-1 rounded-lg bg-[#1E6B37] text-white text-[11px] font-bold cursor-pointer">
                                    + Tambahkan
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Ringkasan & Daftar Pratinjau Penerima -->
                <div class="space-y-2" :data-field-error="(galat('penerima', 2) || galatServer['angkatan']) ? 'true' : 'false'">
                    <div class="flex flex-wrap gap-2">
                        <template x-for="pp in Object.values(pratinjau.per_prodi || {})" :key="'pp-' + pp.prodi_id">
                            <span class="px-3 py-1 rounded-lg bg-[#F0EDE8] text-xs text-[#191919]">
                                <strong x-text="pp.nama"></strong>: <span x-text="pp.jumlah"></span> mhs
                            </span>
                        </template>
                    </div>

                    <div
                        :class="(galat('penerima', 2) !== '' || galatServer['angkatan']) ? 'border-[#BB080B]' : 'border-[#C9C5BE]'"
                        class="border rounded-xl overflow-hidden max-h-64 overflow-y-auto"
                    >
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-[#FAF8F5] border-b border-[#C9C5BE] text-[11px] font-bold uppercase text-[#66625C]">
                                <tr>
                                    <th class="py-2 px-3">NIM</th>
                                    <th class="py-2 px-3">Nama Mahasiswa</th>
                                    <th class="py-2 px-3">Prodi</th>
                                    <th class="py-2 px-3">Angkatan</th>
                                    <th class="py-2 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#C9C5BE]/60">
                                <template x-for="m in pratinjau.mahasiswa" :key="'pm-' + m.id">
                                    <tr>
                                        <td class="py-2 px-3 font-mono" x-text="m.nim"></td>
                                        <td class="py-2 px-3 font-semibold text-[#191919]" x-text="m.nama"></td>
                                        <td class="py-2 px-3" x-text="m.prodi_nama"></td>
                                        <td class="py-2 px-3" x-text="m.angkatan"></td>
                                        <td class="py-2 px-3 text-right">
                                            <button type="button" @click="kecualikan(m.id)" class="text-[#B3261E] font-semibold hover:underline cursor-pointer">
                                                Kecualikan
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="pratinjau.mahasiswa.length === 0">
                                    <td colspan="5" class="py-6 text-center text-[#66625C]">
                                        Pilih minimal satu tahun angkatan atau cari mahasiswa individual untuk mengisi daftar penerima.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p
                        x-show="galat('penerima', 2) !== '' || Boolean(galatServer['angkatan'])"
                        x-text="galat('penerima', 2) || galatServer['angkatan']"
                        x-cloak
                        role="alert"
                        class="mt-1 text-xs font-medium text-[#BB080B]"
                    ></p>
                </div>

                <!-- Mahasiswa Dikecualikan (dapat dimasukkan kembali) -->
                <div
                    x-show="daftarDikecualikan.length > 0"
                    x-cloak
                    class="space-y-2 p-4 rounded-xl border border-[#E8D4A8] bg-[#FEF7E8]"
                    aria-live="polite"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <div>
                            <h3 class="text-xs font-bold text-[#191919]">
                                Mahasiswa Dikecualikan
                                (<span x-text="daftarDikecualikan.length" class="tabular-nums"></span>)
                            </h3>
                            <p class="text-[11px] text-[#945B00] mt-0.5">
                                Mereka tidak akan ditagih. Gunakan “Masukkan kembali” bila pengecualian dibatalkan.
                            </p>
                        </div>
                    </div>
                    <div class="border border-[#E8D4A8] rounded-xl overflow-hidden max-h-48 overflow-y-auto bg-white">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-[#FEF9C3]/60 border-b border-[#E8D4A8] text-[11px] font-bold uppercase text-[#66625C]">
                                <tr>
                                    <th class="py-2 px-3">NIM</th>
                                    <th class="py-2 px-3">Nama Mahasiswa</th>
                                    <th class="py-2 px-3">Prodi</th>
                                    <th class="py-2 px-3">Angkatan</th>
                                    <th class="py-2 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E8D4A8]/60">
                                <template x-for="m in daftarDikecualikan" :key="'dk-' + m.id">
                                    <tr class="bg-white">
                                        <td class="py-2 px-3 font-mono text-[#66625C]" x-text="m.nim"></td>
                                        <td class="py-2 px-3 font-semibold text-[#191919]" x-text="m.nama"></td>
                                        <td class="py-2 px-3 text-[#66625C]" x-text="m.prodi_nama"></td>
                                        <td class="py-2 px-3 text-[#66625C]" x-text="m.angkatan"></td>
                                        <td class="py-2 px-3 text-right">
                                            <button
                                                type="button"
                                                @click="masukkanKembali(m.id)"
                                                class="inline-flex items-center min-h-[32px] px-2.5 py-1 rounded-lg bg-[#1E6B37] hover:bg-[#17552C] text-white text-[11px] font-bold cursor-pointer"
                                            >
                                                Masukkan kembali
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex justify-between pt-2 border-t border-[#C9C5BE]/60">
                    <button type="button" @click="langkah = 1" class="min-h-[42px] px-4 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold cursor-pointer">
                        &larr; Kembali
                    </button>
                    <button
                        type="button"
                        @click="lanjut(2)"
                        class="min-h-[42px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors shadow-xs cursor-pointer"
                    >
                        Lanjut: Tarif &amp; Rekening &rarr;
                    </button>
                </div>
            </div>

            <!-- LANGKAH 3: TARIF & REKENING -->
            <div x-show="langkah === 3" x-cloak class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]/60">
                    <div>
                        <h2 class="text-sm font-bold text-[#191919]">Langkah 3: Tarif &amp; Rekening</h2>
                        <p class="text-xs text-[#66625C] mt-0.5" x-text="kategori === 'skripsi' ? 'Tagihan Skripsi otomatis mengunci rekening Fakultas Rekayasa Sistem.' : 'Atur rekening dan daftar praktikum yang ditagihkan untuk tiap prodi.'"></p>
                    </div>
                    <span class="text-[11px] text-neutral-500">Tanda <span class="text-[#BB080B] font-bold">*</span> wajib diisi</span>
                </div>

                <!-- Rekening Default Fakultas (Terkunci untuk Skripsi) -->
                <div x-show="kategori === 'skripsi'" class="p-4 rounded-xl bg-[#F5EEF8] border border-[#DFC7EC] space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B21A8]">Rekening Terkunci Khusus Skripsi</span>
                            <p class="text-xs font-bold text-[#191919] mt-0.5" x-text="rekeningFakultas.nama_bank + ' • ' + rekeningFakultas.nomor_rekening"></p>
                            <p class="text-xs text-[#403E3B]" x-text="'a.n. ' + rekeningFakultas.atas_nama_rekening"></p>
                        </div>
                        <x-tombol-salin :nilai="$rekeningFakultas['nomor_rekening']" :hanya-angka="true" />
                    </div>
                    <div class="space-y-1 pt-2 border-t border-[#DFC7EC]">
                        <label class="block text-[11px] font-bold text-[#403E3B]">
                            Nominal Sama untuk Semua Prodi <span class="font-normal text-neutral-500">(Opsional)</span>
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="number" min="1" x-model="nominalSkripsiMassal" placeholder="Nominal (Rp)" class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white w-64">
                            <button type="button" @click="terapkanNominalSkripsiMassal()" class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#6B21A8] hover:bg-[#581C87] text-white text-xs font-bold cursor-pointer">
                                Terapkan ke Semua Prodi
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Kartu Per Prodi -->
                <div class="space-y-4">
                    <template x-for="pid in prodiIds" :key="'kp-' + pid">
                        <div class="p-5 rounded-2xl border border-[#C9C5BE] bg-[#FAF8F5] space-y-4" x-if="konfigProdi[pid]">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#C9C5BE]/60 pb-3">
                                <div>
                                    <h3 class="text-sm font-bold text-[#191919]" x-text="prodiMaster[pid]?.nama || 'Prodi'"></h3>
                                    <p class="text-[11px] text-[#66625C]">
                                        Penerima: <strong x-text="pratinjau.per_prodi[pid]?.jumlah || 0"></strong> mahasiswa
                                    </p>
                                </div>
                                <span class="text-sm font-extrabold text-[#191919] tabular-nums" x-text="'Total/Mhs: ' + formatRupiah(subtotalProdi(pid))"></span>
                            </div>

                            <input type="hidden" :name="'prodi[' + pid + '][prodi_id]'" :value="pid">

                            <!-- Rekening Penerima (Hanya dapat diedit untuk Praktikum) -->
                            <div x-show="kategori === 'praktikum'" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div :data-field-error="galatProdiField(pid, 'nama_bank') !== '' ? 'true' : 'false'">
                                    <label class="block text-[11px] font-bold text-[#191919] mb-1">Bank Penerima <span class="text-[#BB080B]">*</span></label>
                                    <input
                                        type="text"
                                        :name="'prodi[' + pid + '][nama_bank]'"
                                        x-model="konfigProdi[pid].nama_bank"
                                        @blur="sentuhField('prodi_' + pid + '_nama_bank')"
                                        @input="ubahField('prodi.' + pid + '.nama_bank')"
                                        placeholder="Contoh: Bank Mandiri"
                                        :class="galatProdiField(pid, 'nama_bank') !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    >
                                    <p x-show="galatProdiField(pid, 'nama_bank') !== ''" x-text="galatProdiField(pid, 'nama_bank')" x-cloak role="alert" class="mt-1 text-[11px] font-medium text-[#BB080B]"></p>
                                </div>
                                <div :data-field-error="galatProdiField(pid, 'nomor_rekening') !== '' ? 'true' : 'false'">
                                    <label class="block text-[11px] font-bold text-[#191919] mb-1">No. Rekening <span class="text-[#BB080B]">*</span></label>
                                    <input
                                        type="text"
                                        :name="'prodi[' + pid + '][nomor_rekening]'"
                                        x-model="konfigProdi[pid].nomor_rekening"
                                        @blur="sentuhField('prodi_' + pid + '_nomor_rekening')"
                                        @input="ubahField('prodi.' + pid + '.nomor_rekening')"
                                        placeholder="Contoh: 161-00-0123456-7"
                                        :class="galatProdiField(pid, 'nomor_rekening') !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    >
                                    <p x-show="galatProdiField(pid, 'nomor_rekening') !== ''" x-text="galatProdiField(pid, 'nomor_rekening')" x-cloak role="alert" class="mt-1 text-[11px] font-medium text-[#BB080B]"></p>
                                </div>
                                <div :data-field-error="galatProdiField(pid, 'atas_nama_rekening') !== '' ? 'true' : 'false'">
                                    <label class="block text-[11px] font-bold text-[#191919] mb-1">Atas Nama Rekening <span class="text-[#BB080B]">*</span></label>
                                    <input
                                        type="text"
                                        :name="'prodi[' + pid + '][atas_nama_rekening]'"
                                        x-model="konfigProdi[pid].atas_nama_rekening"
                                        @blur="sentuhField('prodi_' + pid + '_atas_nama_rekening')"
                                        @input="ubahField('prodi.' + pid + '.atas_nama_rekening')"
                                        placeholder="Contoh: Lab Teknik Elektro FRS"
                                        :class="galatProdiField(pid, 'atas_nama_rekening') !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                        class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    >
                                    <p x-show="galatProdiField(pid, 'atas_nama_rekening') !== ''" x-text="galatProdiField(pid, 'atas_nama_rekening')" x-cloak role="alert" class="mt-1 text-[11px] font-medium text-[#BB080B]"></p>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-bold text-[#191919] mb-1">
                                        Catatan Pembayaran Prodi <span class="font-normal text-neutral-500">(Opsional)</span>
                                    </label>
                                    <input
                                        type="text"
                                        :name="'prodi[' + pid + '][catatan_pembayaran]'"
                                        x-model="konfigProdi[pid].catatan_pembayaran"
                                        placeholder="Contoh: Cantumkan NIM pada berita transfer"
                                        class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                    >
                                </div>
                            </div>

                            <!-- Daftar Item / Praktikum -->
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-[#191919]">
                                        <span x-text="kategori === 'praktikum' ? 'Daftar Praktikum & Harga' : 'Rincian Tagihan Skripsi'"></span>
                                        <span class="text-[#BB080B]">*</span>
                                    </label>
                                    <button type="button" x-show="kategori === 'praktikum'" @click="tambahItem(pid)" class="px-3 py-1 rounded-lg bg-[#191919] hover:bg-[#403E3B] text-white text-[11px] font-bold cursor-pointer">
                                        + Tambah Praktikum
                                    </button>
                                </div>

                                <template x-for="(item, idx) in konfigProdi[pid].items" :key="'it-' + pid + '-' + idx">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-start">
                                        <div class="sm:col-span-7" :data-field-error="galatProdiItem(pid, idx, 'nama_item') !== '' ? 'true' : 'false'">
                                            <input
                                                type="text"
                                                :name="'prodi[' + pid + '][items][' + idx + '][nama_item]'"
                                                x-model="item.nama_item"
                                                @blur="sentuhField('prodi_' + pid + '_item_' + idx + '_nama_item')"
                                                @input="ubahField('prodi.' + pid + '.items.' + idx + '.nama_item')"
                                                placeholder="Nama item / mata praktikum *"
                                                :class="galatProdiItem(pid, idx, 'nama_item') !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                            >
                                            <p x-show="galatProdiItem(pid, idx, 'nama_item') !== ''" x-text="galatProdiItem(pid, idx, 'nama_item')" x-cloak role="alert" class="mt-1 text-[11px] font-medium text-[#BB080B]"></p>
                                        </div>
                                        <div class="sm:col-span-4" :data-field-error="galatProdiItem(pid, idx, 'nominal') !== '' ? 'true' : 'false'">
                                            <input
                                                type="number"
                                                min="1"
                                                :name="'prodi[' + pid + '][items][' + idx + '][nominal]'"
                                                x-model="item.nominal"
                                                @blur="sentuhField('prodi_' + pid + '_item_' + idx + '_nominal')"
                                                @input="ubahField('prodi.' + pid + '.items.' + idx + '.nominal')"
                                                placeholder="Harga (Rp) *"
                                                :class="galatProdiItem(pid, idx, 'nominal') !== '' ? 'border-[#BB080B] bg-[#FDE8E8]/20' : 'border-[#C9C5BE] bg-white'"
                                                class="w-full min-h-[38px] px-3 py-1.5 rounded-xl border text-xs tabular-nums focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                            >
                                            <p x-show="galatProdiItem(pid, idx, 'nominal') !== ''" x-text="galatProdiItem(pid, idx, 'nominal')" x-cloak role="alert" class="mt-1 text-[11px] font-medium text-[#BB080B]"></p>
                                        </div>
                                        <div class="sm:col-span-1 text-right">
                                            <button type="button" x-show="konfigProdi[pid].items.length > 1" @click="hapusItem(pid, idx)" class="px-2.5 py-1.5 rounded-lg border border-[#F2C3BE] bg-[#FBEAE8] text-[#B3261E] text-xs font-bold cursor-pointer">
                                                &times;
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-between pt-2 border-t border-[#C9C5BE]/60">
                    <button type="button" @click="langkah = 2" class="min-h-[42px] px-4 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold cursor-pointer">
                        &larr; Kembali
                    </button>
                    <button
                        type="button"
                        @click="lanjut(3)"
                        class="min-h-[42px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors shadow-xs cursor-pointer"
                    >
                        Lanjut: Tinjau &amp; Terbitkan &rarr;
                    </button>
                </div>
            </div>

            <!-- LANGKAH 4: TINJAU & TERBITKAN -->
            <div x-show="langkah === 4" x-cloak class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="pb-3 border-b border-[#C9C5BE]/60">
                    <h2 class="text-sm font-bold text-[#191919]">Langkah 4: Tinjau &amp; Terbitkan</h2>
                    <p class="text-xs text-[#66625C] mt-0.5">Periksa ringkasan penerima, tarif, dan rekening tujuan sebelum tagihan diterbitkan.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-0.5">
                        <span class="text-[11px] font-bold text-[#66625C] uppercase">Tagihan</span>
                        <p class="font-bold text-[#191919] text-sm mt-1" x-text="judul"></p>
                        <p class="text-[#66625C]" x-text="'Kategori: ' + (kategori === 'skripsi' ? 'Skripsi' : 'Praktikum')"></p>
                        <p class="text-[#66625C] tabular-nums" x-text="'Batas bayar: ' + (batasBayar ? batasBayar.split('-').reverse().join('/') : 'Tanpa batas')"></p>
                    </div>
                    <div class="p-4 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE]">
                        <span class="text-[11px] font-bold text-[#66625C] uppercase">Total Penerima</span>
                        <p class="font-extrabold text-[#191919] text-2xl mt-1 tabular-nums" x-text="pratinjau.total + ' Mahasiswa'"></p>
                    </div>
                    <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA]">
                        <span class="text-[11px] font-bold text-[#1E6B37] uppercase">Estimasi Total Tagihan</span>
                        <p class="font-extrabold text-[#1E6B37] text-2xl mt-1 tabular-nums" x-text="formatRupiah(estimasiTotalDana())"></p>
                    </div>
                </div>

                <div x-show="String(keterangan || '').trim() !== ''" class="p-3.5 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] text-xs">
                    <span class="text-[11px] font-bold text-[#66625C] uppercase block mb-0.5">Keterangan Tambahan</span>
                    <p class="text-[#191919]" x-text="keterangan"></p>
                </div>

                <div class="space-y-2 text-xs">
                    <template x-for="pid in prodiIds" :key="'rv-' + pid">
                        <div class="p-3.5 rounded-xl border border-[#C9C5BE] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-[#191919]" x-text="prodiMaster[pid]?.nama"></p>
                                <p class="text-[11px] text-[#66625C]" x-text="kategori === 'skripsi'
                                    ? (rekeningFakultas.nama_bank + ' • ' + rekeningFakultas.nomor_rekening + ' a.n. ' + rekeningFakultas.atas_nama_rekening)
                                    : (konfigProdi[pid]?.nama_bank + ' • ' + konfigProdi[pid]?.nomor_rekening + ' a.n. ' + konfigProdi[pid]?.atas_nama_rekening)"></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-[#191919] tabular-nums" x-text="(pratinjau.per_prodi[pid]?.jumlah || 0) + ' mhs × ' + formatRupiah(subtotalProdi(pid))"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-between pt-2 border-t border-[#C9C5BE]/60">
                    <button type="button" @click="langkah = 3" class="min-h-[42px] px-4 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold cursor-pointer">
                        &larr; Kembali
                    </button>
                    <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold shadow-xs cursor-pointer">
                        Terbitkan Tagihan Sekarang
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            function formBuatTagihan(konfig) {
                return {
                    langkah: konfig.langkahAwal,
                    kategori: konfig.kategori,
                    judul: konfig.judul,
                    periodeId: konfig.periodeId,
                    batasBayar: konfig.batasBayar,
                    keterangan: konfig.keterangan,
                    prodiMaster: konfig.prodiMaster || {},
                    rekeningFakultas: konfig.rekeningFakultas || {},
                    biayaSkripsiDefault: Number(konfig.biayaSkripsiDefault || 0),
                    angkatanPerProdi: konfig.angkatanPerProdi || {},
                    prodiIds: konfig.prodiIds || [],
                    angkatan: konfig.angkatan || [],
                    angkatanTerpilihDraft: '',
                    tambahanIds: konfig.tambahanIds || [],
                    kecualiIds: konfig.kecualiIds || [],
                    dikecualikanLokal: [],
                    oldProdi: konfig.oldProdi || {},
                    galatServer: konfig.galatServer || {},
                    sentuh: {},
                    sudahCoba: konfig.sudahCoba || { 1: false, 2: false, 3: false },
                    urlPratinjau: konfig.urlPratinjau,
                    urlCariMahasiswa: konfig.urlCariMahasiswa,
                    konfigProdi: {},
                    nominalSkripsiMassal: '',
                    pratinjau: { total: 0, per_prodi: {}, mahasiswa: [], dikecualikan: [], dilewati: [] },
                    sedangMuatPratinjau: false,
                    kataKunciCari: '',
                    hasilCari: [],
                    sedangCari: false,

                    get daftarDikecualikan() {
                        const peta = {};
                        (this.pratinjau.dikecualikan || []).forEach((m) => {
                            peta[m.id] = m;
                        });
                        (this.dikecualikanLokal || []).forEach((m) => {
                            if (! peta[m.id]) {
                                peta[m.id] = m;
                            }
                        });
                        return Object.values(peta).sort((a, b) => String(a.nama || '').localeCompare(String(b.nama || ''), 'id'));
                    },

                    get daftarAngkatanTersedia() {
                        if (! Array.isArray(this.prodiIds) || this.prodiIds.length === 0) {
                            return [];
                        }
                        const terkumpul = new Set();
                        this.prodiIds.forEach((pid) => {
                            const daftar = this.angkatanPerProdi[String(pid)] || this.angkatanPerProdi[pid] || [];
                            (Array.isArray(daftar) ? daftar : []).forEach((th) => {
                                const bersih = String(th || '').trim();
                                if (bersih !== '') {
                                    terkumpul.add(bersih);
                                }
                            });
                        });
                        return Array.from(terkumpul).sort((a, b) => Number(b) - Number(a));
                    },

                    init() {
                        this.sinkronKonfigProdi();
                        this.rapikanAngkatanTerpilih();
                        if (this.prodiIds.length > 0 && (this.angkatan.length > 0 || this.tambahanIds.length > 0)) {
                            this.muatPratinjau();
                        }
                        if (Object.keys(this.galatServer).length > 0) {
                            this.$nextTick(() => setTimeout(() => this.gulirKeGalatPertama(), 150));
                        }
                    },

                    sentuhField(kunci) {
                        this.sentuh[kunci] = true;
                    },

                    ubahField(kunci) {
                        if (this.galatServer[kunci]) {
                            delete this.galatServer[kunci];
                        }
                    },

                    galat(kunci, langkahKe) {
                        const aktif = Boolean(this.sentuh[kunci]) || Boolean(this.sudahCoba[langkahKe]);
                        if (aktif) {
                            return this.galatKlien(kunci) || this.galatServer[kunci] || '';
                        }
                        return this.galatServer[kunci] || '';
                    },

                    galatKlien(kunci) {
                        if (kunci === 'kategori') {
                            return ['praktikum', 'skripsi'].includes(this.kategori) ? '' : 'Kategori tagihan wajib dipilih.';
                        }
                        if (kunci === 'periode_akademik_id') {
                            return String(this.periodeId || '').trim() !== '' ? '' : 'Periode akademik wajib dipilih.';
                        }
                        if (kunci === 'judul') {
                            const bersih = String(this.judul || '').trim();
                            if (bersih === '') {
                                return 'Judul tagihan wajib diisi.';
                            }
                            if (bersih.length > 180) {
                                return 'Judul tagihan maksimal 180 karakter.';
                            }
                            return '';
                        }
                        if (kunci === 'keterangan') {
                            return String(this.keterangan || '').length > 1000 ? 'Keterangan maksimal 1000 karakter.' : '';
                        }
                        if (kunci === 'prodi_ids') {
                            return this.prodiIds.length > 0 ? '' : 'Minimal satu program studi wajib dipilih.';
                        }
                        if (kunci === 'penerima') {
                            if (this.angkatan.length === 0 && this.tambahanIds.length === 0) {
                                return 'Pilih minimal satu tahun angkatan atau tambahkan mahasiswa secara individual.';
                            }
                            if (!this.sedangMuatPratinjau && Number(this.pratinjau.total || 0) === 0) {
                                return 'Tidak ada mahasiswa aktif yang memenuhi filter penerima saat ini.';
                            }
                            return '';
                        }
                        return '';
                    },

                    galatProdiField(pid, field) {
                        const serverKey = 'prodi.' + pid + '.' + field;
                        const sentuhKey = 'prodi_' + pid + '_' + field;
                        const aktif = Boolean(this.sentuh[sentuhKey]) || Boolean(this.sudahCoba[3]);
                        let pesanKlien = '';
                        if (aktif && this.kategori === 'praktikum') {
                            const cfg = this.konfigProdi[pid] || {};
                            if (field === 'nama_bank' && String(cfg.nama_bank || '').trim() === '') {
                                pesanKlien = 'Bank penerima wajib diisi.';
                            } else if (field === 'nomor_rekening' && String(cfg.nomor_rekening || '').trim() === '') {
                                pesanKlien = 'Nomor rekening wajib diisi.';
                            } else if (field === 'atas_nama_rekening' && String(cfg.atas_nama_rekening || '').trim() === '') {
                                pesanKlien = 'Atas nama rekening wajib diisi.';
                            }
                        }
                        if (aktif) {
                            return pesanKlien || this.galatServer[serverKey] || '';
                        }
                        return this.galatServer[serverKey] || '';
                    },

                    galatProdiItem(pid, idx, field) {
                        const serverKey = 'prodi.' + pid + '.items.' + idx + '.' + field;
                        const sentuhKey = 'prodi_' + pid + '_item_' + idx + '_' + field;
                        const aktif = Boolean(this.sentuh[sentuhKey]) || Boolean(this.sudahCoba[3]);
                        let pesanKlien = '';
                        if (aktif) {
                            const item = (this.konfigProdi[pid]?.items || [])[idx] || {};
                            if (field === 'nama_item' && String(item.nama_item || '').trim() === '') {
                                pesanKlien = 'Nama item wajib diisi.';
                            } else if (field === 'nominal') {
                                const nom = Number(item.nominal);
                                if (item.nominal === '' || item.nominal === null || item.nominal === undefined || !Number.isFinite(nom) || nom < 1) {
                                    pesanKlien = 'Nominal minimal Rp 1.';
                                }
                            }
                        }
                        if (aktif) {
                            return pesanKlien || this.galatServer[serverKey] || '';
                        }
                        return this.galatServer[serverKey] || '';
                    },

                    langkahBerisiGalat(no) {
                        if (no === 1) {
                            return ['kategori', 'periode_akademik_id', 'judul', 'keterangan', 'prodi_ids'].some((k) => this.galatKlien(k) !== '');
                        }
                        if (no === 2) {
                            return this.galatKlien('penerima') !== '';
                        }
                        if (no === 3) {
                            for (const pid of this.prodiIds) {
                                const cfg = this.konfigProdi[pid];
                                if (!cfg) {
                                    return true;
                                }
                                if (this.kategori === 'praktikum') {
                                    if (String(cfg.nama_bank || '').trim() === '' || String(cfg.nomor_rekening || '').trim() === '' || String(cfg.atas_nama_rekening || '').trim() === '') {
                                        return true;
                                    }
                                }
                                if (!Array.isArray(cfg.items) || cfg.items.length === 0) {
                                    return true;
                                }
                                for (const item of cfg.items) {
                                    if (String(item.nama_item || '').trim() === '' || Number(item.nominal || 0) < 1) {
                                        return true;
                                    }
                                }
                            }
                            return false;
                        }
                        return false;
                    },

                    gulirKeGalatPertama() {
                        const semua = this.$root.querySelectorAll('[data-field-error="true"]');
                        const pertama = Array.from(semua).find((elemen) => elemen.offsetParent !== null) || semua[0];
                        if (pertama) {
                            pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            const kontrol = pertama.querySelector('input:not([readonly]):not([type="hidden"]):not([type="file"]), select, textarea');
                            if (kontrol) {
                                kontrol.focus({ preventScroll: true });
                            }
                        }
                    },

                    lanjut(dari) {
                        this.sudahCoba[dari] = true;
                        if (this.langkahBerisiGalat(dari)) {
                            this.$nextTick(() => this.gulirKeGalatPertama());
                            return;
                        }
                        if (dari === 1) {
                            this.muatPratinjau();
                        } else if (dari === 2) {
                            this.sinkronKonfigProdi();
                        }
                        this.langkah = dari + 1;
                        this.$nextTick(() => this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    },

                    validasiSubmit(event) {
                        this.sudahCoba[1] = true;
                        this.sudahCoba[2] = true;
                        this.sudahCoba[3] = true;
                        const bermasalah = [1, 2, 3].find((no) => this.langkahBerisiGalat(no));
                        if (bermasalah) {
                            event.preventDefault();
                            this.langkah = bermasalah;
                            this.$nextTick(() => this.gulirKeGalatPertama());
                        }
                    },

                    toggleProdi(id) {
                        id = Number(id);
                        if (this.prodiIds.includes(id)) {
                            this.prodiIds = this.prodiIds.filter((p) => p !== id);
                        } else {
                            this.prodiIds.push(id);
                        }
                        this.sentuhField('prodi_ids');
                        this.ubahField('prodi_ids');
                        this.sinkronKonfigProdi();
                        this.rapikanAngkatanTerpilih();
                        this.muatPratinjau();
                    },

                    rapikanAngkatanTerpilih() {
                        const tersedia = this.daftarAngkatanTersedia;
                        const sebelum = this.angkatan.length;
                        this.angkatan = this.angkatan.filter((th) => tersedia.includes(String(th)));
                        if (this.angkatanTerpilihDraft !== '' && ! tersedia.includes(String(this.angkatanTerpilihDraft))) {
                            this.angkatanTerpilihDraft = '';
                        }
                        if (sebelum !== this.angkatan.length) {
                            this.ubahField('angkatan');
                        }
                    },

                    tambahAngkatanDariDropdown() {
                        const th = String(this.angkatanTerpilihDraft || '').trim();
                        if (th === '' || ! this.daftarAngkatanTersedia.includes(th)) {
                            return;
                        }
                        if (! this.angkatan.includes(th)) {
                            this.angkatan.push(th);
                            this.sentuhField('penerima');
                            this.ubahField('angkatan');
                            this.muatPratinjau();
                        }
                        this.angkatanTerpilihDraft = '';
                    },

                    toggleAngkatan(th) {
                        th = String(th);
                        if (this.angkatan.includes(th)) {
                            this.angkatan = this.angkatan.filter((a) => a !== th);
                        } else {
                            this.angkatan.push(th);
                        }
                        this.sentuhField('penerima');
                        this.ubahField('angkatan');
                        this.muatPratinjau();
                    },

                    sinkronKonfigProdi() {
                        for (const pid of this.prodiIds) {
                            if (!this.konfigProdi[pid]) {
                                const saved = this.oldProdi && this.oldProdi[pid] ? this.oldProdi[pid] : null;
                                const master = this.prodiMaster[pid];
                                const rek = master && master.rekening ? master.rekening : null;
                                const masterItems = master
                                    ? (this.kategori === 'skripsi' ? master.items_skripsi : master.items_praktikum)
                                    : [];
                                let items = [];
                                if (saved && Array.isArray(saved.items) && saved.items.length > 0) {
                                    items = saved.items.map((it) => ({
                                        nama_item: String(it.nama_item ?? ''),
                                        nominal: it.nominal ?? '',
                                    }));
                                } else if (masterItems && masterItems.length > 0) {
                                    items = JSON.parse(JSON.stringify(masterItems));
                                } else {
                                    items = [
                                        this.kategori === 'skripsi'
                                            ? { nama_item: 'Pembayaran Skripsi', nominal: this.biayaSkripsiDefault > 0 ? this.biayaSkripsiDefault : '' }
                                            : { nama_item: '', nominal: '' }
                                    ];
                                }
                                this.konfigProdi[pid] = {
                                    prodi_id: pid,
                                    nama_bank: saved ? String(saved.nama_bank ?? '') : (rek ? rek.nama_bank : ''),
                                    nomor_rekening: saved ? String(saved.nomor_rekening ?? '') : (rek ? rek.nomor_rekening : ''),
                                    atas_nama_rekening: saved ? String(saved.atas_nama_rekening ?? '') : (rek ? rek.atas_nama_rekening : ''),
                                    catatan_pembayaran: saved ? String(saved.catatan_pembayaran ?? '') : (rek ? rek.catatan_pembayaran : ''),
                                    items: items,
                                };
                            }
                        }
                    },

                    gantiKategori(kat) {
                        this.kategori = kat;
                        this.sentuhField('kategori');
                        this.ubahField('kategori');
                        for (const pid of this.prodiIds) {
                            const master = this.prodiMaster[pid];
                            const masterItems = master
                                ? (kat === 'skripsi' ? master.items_skripsi : master.items_praktikum)
                                : [];
                            if (masterItems && masterItems.length > 0) {
                                this.konfigProdi[pid].items = JSON.parse(JSON.stringify(masterItems));
                            } else {
                                this.konfigProdi[pid].items = [
                                    kat === 'skripsi'
                                        ? { nama_item: 'Pembayaran Skripsi', nominal: this.biayaSkripsiDefault > 0 ? this.biayaSkripsiDefault : '' }
                                        : { nama_item: '', nominal: '' }
                                ];
                            }
                        }
                    },

                    terapkanNominalSkripsiMassal() {
                        const nom = Number(this.nominalSkripsiMassal || 0);
                        if (nom <= 0) {
                            return;
                        }
                        for (const pid of this.prodiIds) {
                            if (this.konfigProdi[pid] && this.konfigProdi[pid].items.length > 0) {
                                this.konfigProdi[pid].items[0].nominal = nom;
                                this.ubahField('prodi.' + pid + '.items.0.nominal');
                            }
                        }
                    },

                    tambahItem(pid) {
                        this.konfigProdi[pid].items.push({ nama_item: '', nominal: '' });
                    },

                    hapusItem(pid, idx) {
                        if (this.konfigProdi[pid].items.length > 1) {
                            this.konfigProdi[pid].items.splice(idx, 1);
                        }
                    },

                    subtotalProdi(pid) {
                        const cfg = this.konfigProdi[pid];
                        if (!cfg || !cfg.items) {
                            return 0;
                        }
                        return cfg.items.reduce((sum, it) => sum + (Number(it.nominal) || 0), 0);
                    },

                    estimasiTotalDana() {
                        let total = 0;
                        for (const pid of this.prodiIds) {
                            const jml = this.pratinjau.per_prodi[pid] ? Number(this.pratinjau.per_prodi[pid].jumlah || 0) : 0;
                            total += jml * this.subtotalProdi(pid);
                        }
                        return total;
                    },

                    formatRupiah(n) {
                        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                    },

                    async muatPratinjau() {
                        if (this.prodiIds.length === 0) {
                            this.pratinjau = { total: 0, per_prodi: {}, mahasiswa: [], dikecualikan: [], dilewati: [] };
                            this.dikecualikanLokal = [];
                            return;
                        }
                        this.sedangMuatPratinjau = true;
                        const params = new URLSearchParams();
                        this.prodiIds.forEach((id) => params.append('prodi_ids[]', id));
                        this.angkatan.forEach((a) => params.append('angkatan[]', a));
                        this.tambahanIds.forEach((id) => params.append('tambahan_user_ids[]', id));
                        this.kecualiIds.forEach((id) => params.append('dikecualikan_user_ids[]', id));
                        try {
                            const res = await fetch(this.urlPratinjau + '?' + params.toString(), {
                                headers: { 'Accept': 'application/json' }
                            });
                            if (res.ok) {
                                this.pratinjau = await res.json();
                                const idsTerpilih = new Set((this.pratinjau.mahasiswa || []).map((m) => m.id));
                                const idsServerKecuali = new Set((this.pratinjau.dikecualikan || []).map((m) => m.id));
                                this.dikecualikanLokal = (this.dikecualikanLokal || []).filter(
                                    (m) => ! idsTerpilih.has(m.id) && ! idsServerKecuali.has(m.id)
                                );
                            }
                        } finally {
                            this.sedangMuatPratinjau = false;
                        }
                    },

                    async cariMahasiswa() {
                        if (this.prodiIds.length === 0 || this.kataKunciCari.trim().length < 2) {
                            this.hasilCari = [];
                            return;
                        }
                        this.sedangCari = true;
                        const params = new URLSearchParams();
                        this.prodiIds.forEach((id) => params.append('prodi_ids[]', id));
                        params.set('q', this.kataKunciCari.trim());
                        const sudah = this.pratinjau.mahasiswa.map((m) => m.id);
                        sudah.forEach((id) => params.append('kecualikan_ids[]', id));
                        try {
                            const res = await fetch(this.urlCariMahasiswa + '?' + params.toString(), {
                                headers: { 'Accept': 'application/json' }
                            });
                            if (res.ok) {
                                const json = await res.json();
                                this.hasilCari = json.data || [];
                            }
                        } finally {
                            this.sedangCari = false;
                        }
                    },

                    tambahIndividu(id) {
                        id = Number(id);
                        this.kecualiIds = this.kecualiIds.filter((x) => x !== id);
                        this.dikecualikanLokal = (this.dikecualikanLokal || []).filter((m) => m.id !== id);
                        if (!this.tambahanIds.includes(id)) {
                            this.tambahanIds.push(id);
                        }
                        this.sentuhField('penerima');
                        this.ubahField('angkatan');
                        this.hasilCari = this.hasilCari.filter((m) => m.id !== id);
                        this.muatPratinjau();
                    },

                    kecualikan(id) {
                        id = Number(id);
                        const baris = (this.pratinjau.mahasiswa || []).find((m) => m.id === id);
                        if (baris && ! (this.dikecualikanLokal || []).some((m) => m.id === id)) {
                            this.dikecualikanLokal.push({ ...baris });
                        }
                        if (this.tambahanIds.includes(id)) {
                            this.tambahanIds = this.tambahanIds.filter((x) => x !== id);
                        }
                        if (! this.kecualiIds.includes(id)) {
                            this.kecualiIds.push(id);
                        }
                        this.sentuhField('penerima');
                        this.muatPratinjau();
                    },

                    masukkanKembali(id) {
                        id = Number(id);
                        const dariLokal = (this.dikecualikanLokal || []).find((m) => m.id === id);
                        const dariServer = (this.pratinjau.dikecualikan || []).find((m) => m.id === id);
                        const baris = dariLokal || dariServer || null;
                        const sumber = baris?.sumber || 'batch';
                        const angkatanMhs = String(baris?.angkatan || '').trim();
                        const masihDalamBatch = angkatanMhs !== '' && this.angkatan.includes(angkatanMhs);

                        this.kecualiIds = this.kecualiIds.filter((x) => x !== id);
                        this.dikecualikanLokal = (this.dikecualikanLokal || []).filter((m) => m.id !== id);

                        if (sumber === 'individual' || ! masihDalamBatch) {
                            if (! this.tambahanIds.includes(id)) {
                                this.tambahanIds.push(id);
                            }
                        }

                        this.sentuhField('penerima');
                        this.ubahField('angkatan');
                        this.muatPratinjau();
                    },
                };
            }
        </script>
    @endpush
</x-layouts.app>
