@props([
    'target',
    'kolom' => [],
    'action',
    'mode' => 'permohonan',
    'daftarProdi' => collect(),
    'daftarAngkatan' => [],
    'labelKataSandi' => 'Kata Sandi Anda',
])

@php
    $adalahPermohonan = $mode === 'permohonan';
    $kunciButuhBukti = $adalahPermohonan
        ? collect($kolom)->filter(fn ($k) => $k->buktiWajib())->map(fn ($k) => $k->value)->values()->all()
        : [];
    $kelasInput = 'w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]';
@endphp

<form
    action="{{ $action }}"
    method="POST"
    @if($adalahPermohonan) enctype="multipart/form-data" @endif
    x-data="{
        terpilih: @js(array_values((array) old('kolom', []))),
        butuhBukti: @js($kunciButuhBukti),
        get perluBukti() { return this.terpilih.some(k => this.butuhBukti.includes(k)); }
    }"
    class="space-y-5 text-xs"
>
    @csrf

    <fieldset class="space-y-2">
        <legend class="font-semibold text-[#191919]">
            1. Pilih data yang ingin diubah <span class="text-[#BB080B]">*</span>
        </legend>
        <p class="text-[11px] text-neutral-500">Anda dapat memilih lebih dari satu. Formulir isian muncul sesuai pilihan.</p>

        <div class="flex flex-wrap gap-2 pt-1">
            @foreach($kolom as $k)
                <label class="relative cursor-pointer select-none">
                    <input
                        type="checkbox"
                        name="kolom[]"
                        value="{{ $k->value }}"
                        x-model="terpilih"
                        class="peer sr-only"
                    >
                    <span
                        class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border font-bold transition-all peer-focus-visible:ring-2 peer-focus-visible:ring-[#BB080B] peer-focus-visible:ring-offset-1"
                        :class="terpilih.includes('{{ $k->value }}') ? 'bg-[#BB080B] text-white border-[#BB080B] shadow-xs' : 'bg-white text-neutral-700 border-[#C9C5BE] hover:bg-[#F0EDE8]'"
                    >
                        <svg x-show="terpilih.includes('{{ $k->value }}')" style="display: none;" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        {{ $k->labelRingkas() }}
                    </span>
                </label>
            @endforeach
        </div>

        @error('kolom')
            <p class="text-[11px] font-semibold text-[#BB080B]">{{ $message }}</p>
        @enderror
    </fieldset>

    <div x-show="terpilih.length > 0" style="display: none;" class="space-y-4">
        <div class="font-semibold text-[#191919]">2. Isi data baru</div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach($kolom as $k)
                @php
                    $nilaiSaatIni = $k->nilaiSaatIni($target);
                    $namaInput = "perubahan[{$k->value}]";
                    $kunciGalat = "perubahan.{$k->value}";
                    $nilaiLama = old($kunciGalat);
                @endphp

                <div
                    x-show="terpilih.includes('{{ $k->value }}')"
                    style="display: none;"
                    class="{{ $k->tipeInput() === 'textarea' ? 'sm:col-span-2' : '' }} p-3.5 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/70 space-y-2 min-w-0"
                >
                    <label for="perubahan-{{ $k->value }}" class="block font-semibold text-[#191919]">
                        {{ $k->label() }} baru <span class="text-[#BB080B]">*</span>
                    </label>

                    <p class="text-[11px] text-neutral-500 break-words">
                        Saat ini: <span class="font-bold text-[#191919]">{{ $k->tampilkan($nilaiSaatIni) }}</span>
                    </p>

                    @switch($k->tipeInput())
                        @case('prodi')
                            <select
                                id="perubahan-{{ $k->value }}"
                                name="{{ $namaInput }}"
                                :disabled="! terpilih.includes('{{ $k->value }}')"
                                class="{{ $kelasInput }}"
                            >
                                <option value="">-- Pilih program studi --</option>
                                @foreach($daftarProdi as $prodi)
                                    <option value="{{ $prodi->id }}" @selected((string) $nilaiLama === (string) $prodi->id)>{{ $prodi->nama }}</option>
                                @endforeach
                            </select>
                            @break

                        @case('angkatan')
                            <select
                                id="perubahan-{{ $k->value }}"
                                name="{{ $namaInput }}"
                                :disabled="! terpilih.includes('{{ $k->value }}')"
                                class="{{ $kelasInput }}"
                            >
                                <option value="">-- Pilih tahun angkatan --</option>
                                @foreach(collect($daftarAngkatan)->sortDesc() as $tahun)
                                    <option value="{{ $tahun }}" @selected((string) $nilaiLama === (string) $tahun)>{{ $tahun }}</option>
                                @endforeach
                            </select>
                            @break

                        @case('textarea')
                            <textarea
                                id="perubahan-{{ $k->value }}"
                                name="{{ $namaInput }}"
                                rows="2"
                                :disabled="! terpilih.includes('{{ $k->value }}')"
                                class="{{ $kelasInput }} min-h-[64px]"
                            >{{ old($kunciGalat) }}</textarea>
                            @break

                        @default
                            <input
                                id="perubahan-{{ $k->value }}"
                                type="{{ $k->tipeInput() }}"
                                name="{{ $namaInput }}"
                                value="{{ old($kunciGalat) }}"
                                @if($k->tipeInput() === 'tel') inputmode="numeric" maxlength="13" placeholder="08xxxxxxxxxx" @endif
                                :disabled="! terpilih.includes('{{ $k->value }}')"
                                class="{{ $kelasInput }}"
                            >
                    @endswitch

                    <p class="text-[11px] text-neutral-500">{{ $k->petunjuk() }}</p>

                    @error($kunciGalat)
                        <p class="text-[11px] font-semibold text-[#BB080B]">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        @if($adalahPermohonan)
            <div class="space-y-1.5">
                <label for="bukti-perubahan-data" class="block font-semibold text-[#191919]">
                    Bukti pendukung
                    <span x-show="perluBukti" style="display: none;" class="text-[#BB080B]">*</span>
                    <span x-show="! perluBukti" style="display: none;" class="font-normal text-neutral-500">(opsional)</span>
                </label>
                <input
                    id="bukti-perubahan-data"
                    type="file"
                    name="bukti"
                    accept=".jpg,.jpeg,.png,.pdf"
                    class="block w-full text-xs text-neutral-600 file:mr-3 file:min-h-[40px] file:px-4 file:py-2 file:rounded-xl file:border-0 file:bg-[#191919] file:text-white file:font-semibold hover:file:bg-neutral-800"
                >
                <p class="text-[11px] text-neutral-500">KTP, KTM, SK, ijazah, atau dokumen resmi lain yang menunjukkan data yang benar. Format JPG, PNG, atau PDF (maks. 5 MB).</p>
                @error('bukti')
                    <p class="text-[11px] font-semibold text-[#BB080B]">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="space-y-1.5">
            <label for="alasan-perubahan-data" class="block font-semibold text-[#191919]">
                Alasan perubahan <span class="text-[#BB080B]">*</span>
            </label>
            <textarea
                id="alasan-perubahan-data"
                name="alasan"
                rows="2"
                placeholder="Contoh: Terdapat kesalahan penulisan nama saat pendaftaran."
                class="{{ $kelasInput }} min-h-[64px]"
            >{{ old('alasan') }}</textarea>
            @error('alasan')
                <p class="text-[11px] font-semibold text-[#BB080B]">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="kata-sandi-perubahan-data" class="block font-semibold text-[#191919]">
                {{ $labelKataSandi }} <span class="text-[#BB080B]">*</span>
            </label>
            <input
                id="kata-sandi-perubahan-data"
                type="password"
                name="password"
                autocomplete="current-password"
                placeholder="Konfirmasi dengan kata sandi"
                class="{{ $kelasInput }}"
            >
            @error('password')
                <p class="text-[11px] font-semibold text-[#BB080B]">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="pt-1">
        <button
            type="submit"
            :disabled="terpilih.length === 0"
            class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] disabled:opacity-50 disabled:cursor-not-allowed"
        >
            {{ $adalahPermohonan ? 'Kirim Permohonan Perubahan' : 'Simpan Perubahan Langsung' }}
        </button>
    </div>
</form>
