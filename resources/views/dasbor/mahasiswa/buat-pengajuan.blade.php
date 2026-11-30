<x-layouts.app>
    <x-slot:title>Ajukan {{ $layanan->nama }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Layanan Saya', 'url' => route('dasbor.mahasiswa.layanan-saya')],
            ['label' => 'Pengajuan ' . $layanan->nama]
        ]
    </x-slot:breadcrumbs>

    @php
        $profil = $user->profilMahasiswa ?? $user->profilDosen;
        $draftData = $pengajuan?->snapshot_data['data_form'] ?? [];
        $hasPersyaratan = $layanan->persyaratan->count() > 0;
        
        $langkahItems = [
            ['nomor' => 1, 'judul' => 'Isian Formulir', 'deskripsi' => 'Biodata & Keperluan'],
        ];
        if ($hasPersyaratan) {
            $langkahItems[] = ['nomor' => 2, 'judul' => 'Unggah Berkas', 'deskripsi' => 'Persyaratan Dokumen'];
            $langkahItems[] = ['nomor' => 3, 'judul' => 'Konfirmasi', 'deskripsi' => 'Periksa & Ajukan'];
        } else {
            $langkahItems[] = ['nomor' => 2, 'judul' => 'Konfirmasi', 'deskripsi' => 'Periksa & Ajukan'];
        }
    @endphp

    <div 
        x-data="{
            langkahAktif: 1,
            totalLangkah: {{ count($langkahItems) }},
            hasPersyaratan: {{ $hasPersyaratan ? 'true' : 'false' }},
            jenis_pengajuan: '{{ old('jenis_pengajuan', $draftData['jenis_pengajuan'] ?? 'Personal') }}',
            anggotaList: {{ Js::from($draftData['anggota_kelompok'] ?? [
                ['nama' => $user->name, 'nim' => $profil?->nim ?? '', 'kontak' => $profil?->no_hp ?? '', 'is_ketua' => true],
                ['nama' => '', 'nim' => '', 'kontak' => '', 'is_ketua' => false]
            ]) }},
            tambahAnggota() {
                if (this.anggotaList.length < {{ $layanan->max_anggota ?? 6 }}) {
                    this.anggotaList.push({ nama: '', nim: '', kontak: '', is_ketua: false });
                }
            },
            hapusAnggota(index) {
                if (this.anggotaList.length > {{ $layanan->min_anggota ?? 2 }} && index > 0) {
                    this.anggotaList.splice(index, 1);
                }
            }
        }"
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
            @if(!empty($layanan->template_pdf) || app(\App\Services\PdfRegistry::class)->punyaView($layanan))
                <div class="shrink-0">
                    <a 
                        href="{{ route('layanan.pratinjau-template', $layanan->slug) }}" 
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

        <!-- Stepper Penanda Tahapan M1 -->
        <div class="bg-white p-5 rounded-2xl border border-[#C9C5BE] shadow-xs">
            <x-stepper :langkah="$langkahItems" alpineLangkah="langkahAktif" />
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                <div class="font-bold">Terdapat beberapa data yang perlu diperiksa:</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Formulir Multi-Langkah -->
        <form 
            id="form-pengajuan"
            method="POST" 
            action="{{ $pengajuan ? route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) : route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layanan->slug]) }}"
            class="space-y-6"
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

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($layanan->kolom as $kolom)
                            @php
                                $valLama = old($kolom->nama_kolom, $draftData[$kolom->nama_kolom] ?? null);
                                $xShowCond = '';
                                if (!empty($kolom->kondisi_kolom)) {
                                    $op = $kolom->kondisi_operator ?: '=';
                                    if ($op === '=' || $op === '==') {
                                        $xShowCond = "{$kolom->kondisi_kolom} === '{$kolom->kondisi_nilai}'";
                                    } elseif ($op === '!=' || $op === '<>') {
                                        $xShowCond = "{$kolom->kondisi_kolom} !== '{$kolom->kondisi_nilai}'";
                                    }
                                }
                            @endphp

                            <!-- Kolom Otomatis Dari Akun (Read-only) -->
                            @if($kolom->tipe_kolom->value === 'otomatis_dari_akun')
                                @php
                                    $autoVal = match($kolom->nama_kolom) {
                                        'nama' => $user->profilDosen ? ($user->name . ($user->profilDosen->gelar ? ', ' . $user->profilDosen->gelar : '')) : $user->name,
                                        'nim' => $user->profilMahasiswa?->nim ?? '',
                                        'nidn' => $user->profilDosen?->nidn ?? '',
                                        'prodi' => $profil?->prodi?->nama ?? '',
                                        'semester' => (string) ($user->profilMahasiswa?->semester_berjalan ?? 1),
                                        'tahun_akademik' => app(\App\Services\NormalisasiService::class)->formatTahunAkademik(),
                                        'tempat_lahir' => $user->profilMahasiswa?->tempat_lahir ?? '',
                                        'tanggal_lahir' => $user->profilMahasiswa?->tanggal_lahir?->format('d/m/Y') ?? '',
                                        'no_hp', 'kontak', 'no_wa' => $user->profilMahasiswa?->no_hp ?? $user->profilMahasiswa?->no_wa ?? $user->profilDosen?->no_wa ?? '',
                                        default => $valLama ?? '',
                                    };
                                @endphp
                                <div class="space-y-1.5 {{ in_array($kolom->nama_kolom, ['nama', 'prodi']) ? 'md:col-span-2' : '' }}" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        <span class="text-[10px] text-neutral-400 font-normal">(Otomatis dari Akun)</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="{{ $kolom->nama_kolom }}" 
                                        value="{{ $autoVal }}" 
                                        readonly
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 text-xs font-medium cursor-not-allowed focus:outline-none"
                                    >
                                </div>

                            <!-- Kolom Teks Pendek -->
                            @elseif($kolom->tipe_kolom->value === 'teks' || $kolom->tipe_kolom->value === 'teks_pendek')
                                <div class="space-y-1.5 {{ in_array($kolom->nama_kolom, ['keperluan', 'tujuan_surat', 'instansi', 'judul', 'nama_instansi', 'jabatan_tujuan']) ? 'md:col-span-2' : '' }}" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="text" 
                                        name="{{ $kolom->nama_kolom }}" 
                                        value="{{ $valLama }}"
                                        placeholder="Ketik {{ strtolower($kolom->label) }}..."
                                        {{ $kolom->wajib ? 'required' : '' }}
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] focus:border-[#BB080B] bg-white transition-all"
                                    >
                                </div>

                            <!-- Kolom Teks Panjang (Area Teks) -->
                            @elseif($kolom->tipe_kolom->value === 'area_teks' || $kolom->tipe_kolom->value === 'teks_panjang')
                                <div class="space-y-1.5 md:col-span-2" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <textarea 
                                        name="{{ $kolom->nama_kolom }}" 
                                        rows="3"
                                        placeholder="Ketik rincian {{ strtolower($kolom->label) }}..."
                                        {{ $kolom->wajib ? 'required' : '' }}
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] focus:border-[#BB080B] bg-white transition-all"
                                    >{{ $valLama }}</textarea>
                                </div>

                            <!-- Kolom Pilihan Dropdown -->
                            @elseif($kolom->tipe_kolom->value === 'pilihan')
                                <div class="space-y-1.5" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <select 
                                        name="{{ $kolom->nama_kolom }}" 
                                        x-model="{{ $kolom->nama_kolom }}"
                                        {{ $kolom->wajib ? 'required' : '' }}
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] bg-white"
                                    >
                                        <option value="">-- Pilih {{ $kolom->label }} --</option>
                                        @foreach($kolom->nilai_pilihan ?? [] as $opsi)
                                            <option value="{{ $opsi }}" {{ $valLama == $opsi ? 'selected' : '' }}>{{ $opsi }}</option>
                                        @endforeach
                                    </select>
                                </div>

                            <!-- Kolom Pilih Dosen -->
                            @elseif($kolom->tipe_kolom->value === 'pilih_dosen')
                                <div class="space-y-1.5 md:col-span-2" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <x-pemilih-dosen
                                        :name="$kolom->nama_kolom"
                                        :label="$kolom->label"
                                        :wajib="$kolom->wajib"
                                        :selected="$valLama"
                                    />
                                </div>

                            <!-- Kolom Angka -->
                            @elseif($kolom->tipe_kolom->value === 'angka')
                                <div class="space-y-1.5" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="number" 
                                        name="{{ $kolom->nama_kolom }}" 
                                        value="{{ $valLama }}"
                                        {{ $kolom->wajib ? 'required' : '' }}
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] bg-white"
                                    >
                                </div>

                            <!-- Kolom Tanggal -->
                            @elseif($kolom->tipe_kolom->value === 'tanggal')
                                <div class="space-y-1.5" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <input 
                                        type="date" 
                                        name="{{ $kolom->nama_kolom }}" 
                                        value="{{ $valLama }}"
                                        {{ $kolom->wajib ? 'required' : '' }}
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B] bg-white"
                                    >
                                </div>

                            <!-- Kolom Rentang Tanggal -->
                            @elseif($kolom->tipe_kolom->value === 'rentang_tanggal')
                                <div class="space-y-1.5 md:col-span-2" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <label class="block text-xs font-semibold text-neutral-700">
                                        {{ $kolom->label }}
                                        @if($kolom->wajib) <span class="text-[#BB080B] font-bold">*</span> @endif
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <span class="text-[11px] text-neutral-500 mb-1 block">Tanggal Mulai:</span>
                                            <input 
                                                type="date" 
                                                name="{{ $kolom->nama_kolom }}_mulai" 
                                                value="{{ old($kolom->nama_kolom.'_mulai', $draftData[$kolom->nama_kolom.'_mulai'] ?? '') }}"
                                                class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"
                                            >
                                        </div>
                                        <div>
                                            <span class="text-[11px] text-neutral-500 mb-1 block">Tanggal Selesai:</span>
                                            <input 
                                                type="date" 
                                                name="{{ $kolom->nama_kolom }}_selesai" 
                                                value="{{ old($kolom->nama_kolom.'_selesai', $draftData[$kolom->nama_kolom.'_selesai'] ?? '') }}"
                                                class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"
                                            >
                                        </div>
                                    </div>
                                </div>

                            <!-- Kolom Anggota Kelompok (2 - 6 Orang) -->
                            @elseif($kolom->tipe_kolom->value === 'anggota_kelompok')
                                <div class="space-y-3 md:col-span-2 border-t border-[#C9C5BE]/60 pt-4" @if(!empty($xShowCond)) x-show="{{ $xShowCond }}" @endif>
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <label class="block text-xs font-bold text-[#191919]">
                                                {{ $kolom->label }} ({{ $layanan->min_anggota ?? 2 }} sampai {{ $layanan->max_anggota ?? 6 }} Orang)
                                            </label>
                                            <p class="text-[11px] text-neutral-500">Ketua kelompok wajib terdaftar di baris pertama.</p>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="tambahAnggota"
                                            x-show="anggotaList.length < {{ $layanan->max_anggota ?? 6 }}"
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
                                                    class="flex-1 px-3 py-1.5 rounded-lg border border-[#C9C5BE] text-xs"
                                                    required
                                                >
                                                <input 
                                                    type="text" 
                                                    :name="'anggota_kelompok[' + idx + '][nim]'" 
                                                    x-model="anggota.nim" 
                                                    placeholder="NIM..." 
                                                    class="w-32 px-3 py-1.5 rounded-lg border border-[#C9C5BE] text-xs font-mono"
                                                    required
                                                >
                                                <button 
                                                    type="button" 
                                                    @click="hapusAnggota(idx)" 
                                                    x-show="idx > 0 && anggotaList.length > {{ $layanan->min_anggota ?? 2 }}"
                                                    class="text-xs text-red-600 hover:underline px-2 py-1 shrink-0"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <!-- Tombol Navigasi Langkah 1 -->
                    <div class="flex items-center justify-between pt-4 border-t border-[#C9C5BE]/60">
                        <button 
                            type="submit" 
                            formaction="{{ $pengajuan ? route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) : route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug]) }}"
                            class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8] transition-colors"
                        >
                            Simpan Draf Saja
                        </button>

                        <button 
                            type="button" 
                            @click="langkahAktif = 2"
                            class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs"
                        >
                            Lanjutkan ke Tahap Berikutnya &rarr;
                        </button>
                    </div>
                </div>
            </div>

            <!-- ================= LANGKAH 2: PERSYARATAN BERKAS (JIKA ADA) ================= -->
            @if($hasPersyaratan)
                <div x-show="langkahAktif === 2" class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-6">
                        <div class="border-b border-[#C9C5BE]/60 pb-3">
                            <h2 class="text-base font-bold text-[#191919]">Unggah Berkas Persyaratan</h2>
                            <p class="text-xs text-neutral-500">
                                Unggah dokumen pendukung sesuai format dan ukuran batas maksimal yang ditentukan.
                            </p>
                        </div>

                        <div class="space-y-4">
                            @foreach($layanan->persyaratan->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin) as $syarat)
                                @php
                                    $berkasSyarat = $pengajuan?->berkasAktif?->firstWhere('persyaratan_id', $syarat->id);
                                @endphp
                                <x-unggah-berkas 
                                    :persyaratan="$syarat"
                                    :pengajuan="$pengajuan"
                                    :berkas="$berkasSyarat"
                                    :bisaUbah="true"
                                />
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
                                @click="langkahAktif = 3"
                                class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609]"
                            >
                                Periksa Ringkasan &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- ================= LANGKAH TERAKHIR: PRATINJAU & KONFIRMASI ================= -->
            <div x-show="(hasPersyaratan && langkahAktif === 3) || (!hasPersyaratan && langkahAktif === 2)" class="space-y-6">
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
                                formaction="{{ $pengajuan ? route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) : route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layanan->slug]) }}"
                                class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-neutral-700 text-xs font-semibold hover:bg-[#F0EDE8]"
                            >
                                Simpan Draf
                            </button>

                            <button 
                                type="submit" 
                                class="px-6 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all shadow-md flex items-center gap-2"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Ajukan Permohonan Resmi</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
