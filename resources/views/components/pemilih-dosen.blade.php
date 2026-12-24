@props([
    'name',
    'id' => null,
    'label' => 'Dosen Pembimbing',
    'selected' => null,
    'placeholder' => 'Pilih Dosen...',
    'wajib' => false,
    'bantuan' => null,
    'galat' => null,
    'disabled' => false,
    'dosenList' => null,
    'prodiId' => null,
    'prodiAlpine' => null,
])

@php
    use App\Support\DaftarDosenPilihan;

    $selectId = $id ?? ($name ?? 'dosen-'.md5((string) $name));
    $selectedValue = (string) old($name, $selected ?? '');
    $opsi = $dosenList === null
        ? DaftarDosenPilihan::opsi()
        : DaftarDosenPilihan::dariDaftar($dosenList);

    $prodiIdStr = ($prodiId === null || $prodiId === '') ? '' : (string) $prodiId;
    $modeDinamis = filled($prodiAlpine);
    $tampilkanTombol = $modeDinamis || $prodiIdStr !== '';

    $prodiTerpilih = '';
    foreach ($opsi as $dosen) {
        if ($dosen['id'] === $selectedValue) {
            $prodiTerpilih = $dosen['prodi_id'];
            break;
        }
    }

    $mulaiLintas = $prodiIdStr !== '' && $selectedValue !== '' && $prodiTerpilih !== $prodiIdStr;
    $menungguProdi = $modeDinamis && $prodiIdStr === '' && ! $mulaiLintas;
    $kelompok = $menungguProdi
        ? []
        : DaftarDosenPilihan::kelompokUntukTampilan($opsi, $prodiIdStr, $mulaiLintas || $prodiIdStr === '');
    $placeholderAwal = $menungguProdi ? 'Pilih program studi dahulu' : $placeholder;
    $jumlahOpsiAwal = 0;
    foreach ($kelompok as $grup) {
        $jumlahOpsiAwal += count($grup['opsi']);
    }
    $pesanKosongAwal = $jumlahOpsiAwal === 0 && ! $menungguProdi;

    $borderClasses = $galat
        ? 'border-[#BB080B] text-[#BB080B] focus:border-[#BB080B] focus:ring-[#BB080B]'
        : 'border-[#C9C5BE] text-[#191919] hover:border-[#191919]/40 focus:border-[#BB080B] focus:ring-[#BB080B]';

    $konfig = [
        'semua' => $opsi,
        'prodiId' => $prodiIdStr,
        'prodiSumber' => $prodiAlpine,
        'mulaiLintas' => $mulaiLintas,
        'modeDinamis' => $modeDinamis,
        'placeholder' => $placeholder,
    ];
@endphp

@once
    <script>
        window.pemilihDosen = function (konfig) {
            return {
                lintas: Boolean(konfig.mulaiLintas),
                prodiTetap: konfig.prodiId ? String(konfig.prodiId) : '',
                prodiLangsung: konfig.prodiId ? String(konfig.prodiId) : '',
                prodiSumber: konfig.prodiSumber || '',
                modeDinamis: Boolean(konfig.modeDinamis),
                semua: konfig.semua || [],
                placeholderAwal: konfig.placeholder || 'Pilih Dosen...',
                jumlah: 0,
                pertama: true,
                prodiAktif() {
                    if (!this.prodiSumber) {
                        return this.prodiTetap;
                    }

                    const langsung = this.prodiLangsung || '';
                    const induk = this.$el.parentElement ? this.$el.parentElement.closest('[x-data]') : null;
                    if (induk && window.Alpine) {
                        const data = window.Alpine.$data(induk);
                        const nilai = this.prodiSumber.split('.').reduce((obj, kunci) => (obj == null ? undefined : obj[kunci]), data);
                        if (nilai !== null && nilai !== undefined && nilai !== '') {
                            return String(nilai);
                        }
                    }

                    return langsung;
                },
                punyaProdi() {
                    return this.prodiAktif() !== '';
                },
                menungguProdi() {
                    return this.modeDinamis && !this.punyaProdi() && !this.lintas;
                },
                kosong() {
                    return this.jumlah === 0 && !this.menungguProdi();
                },
                gambar() {
                    const select = this.$refs.pilih;
                    if (!select) {
                        return;
                    }

                    const sebelumnya = select.value;
                    const placeholder = select.querySelector('option[value=""]');
                    select.querySelectorAll('optgroup, option:not([value=""])').forEach((el) => el.remove());

                    if (placeholder) {
                        placeholder.textContent = this.menungguProdi() ? 'Pilih program studi dahulu' : this.placeholderAwal;
                    }

                    const prodi = this.prodiAktif();
                    const punyaProdi = prodi !== '';
                    const pakaiLintas = this.lintas && punyaProdi;
                    let daftar = this.semua;

                    if (this.menungguProdi()) {
                        daftar = [];
                    } else if (punyaProdi && !this.lintas) {
                        daftar = this.semua.filter((dosen) => String(dosen.prodi_id) === String(prodi));
                    }

                    const labelDari = (dosen) => (pakaiLintas ? dosen.label_lintas : dosen.label);
                    const tambahOpsi = (induk, dosen) => {
                        const option = document.createElement('option');
                        option.value = String(dosen.id);
                        option.textContent = labelDari(dosen);
                        induk.appendChild(option);
                    };

                    if (!pakaiLintas) {
                        daftar.forEach((dosen) => tambahOpsi(select, dosen));
                        this.jumlah = daftar.length;
                    } else {
                        const milik = daftar.filter((dosen) => String(dosen.prodi_id) === String(prodi));
                        const lain = daftar.filter((dosen) => String(dosen.prodi_id) !== String(prodi));
                        const buatGrup = (nama, anggota) => {
                            if (anggota.length === 0) {
                                return;
                            }
                            const grup = document.createElement('optgroup');
                            grup.label = nama;
                            anggota.forEach((dosen) => tambahOpsi(grup, dosen));
                            select.appendChild(grup);
                        };

                        buatGrup('Program studi Anda', milik);

                        const kelompok = {};
                        lain.forEach((dosen) => {
                            const nama = dosen.prodi_nama ? dosen.prodi_nama : 'Belum ada homebase';
                            if (!kelompok[nama]) {
                                kelompok[nama] = [];
                            }
                            kelompok[nama].push(dosen);
                        });

                        Object.keys(kelompok).sort().forEach((nama) => buatGrup(nama, kelompok[nama]));
                        this.jumlah = milik.length + lain.length;
                    }

                    const masihAda = Array.from(select.options).some((option) => option.value === sebelumnya);
                    select.value = masihAda ? sebelumnya : '';

                    const nilaiBerubah = select.value !== sebelumnya;
                    const paintPertama = this.pertama;
                    if (this.pertama) {
                        this.pertama = false;
                    } else if (nilaiBerubah) {
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    // Beritahu form induk agar disable opsi saling eksklusif diterapkan ulang
                    // setelah rebuild (termasuk paint pertama, filter prodi, dan lintas prodi).
                    this.$nextTick(() => {
                        this.$dispatch('dosen-opsi-digambar', {
                            name: select.getAttribute('name') || '',
                            value: select.value || '',
                        });
                    });
                },
            };
        };
    </script>
@endonce

<div
    class="w-full"
    x-data="pemilihDosen(@js($konfig))"
    x-effect="gambar()"
    @prodi-pengaju-berubah.window="if (prodiSumber) { prodiLangsung = String($event.detail ?? '') }"
    data-prodi-pengaju="{{ $prodiIdStr }}"
>
    @if($label || $tampilkanTombol)
        <div class="mb-1.5 flex items-center justify-between gap-2">
            @if($label)
                <label for="{{ $selectId }}" class="block text-sm font-medium text-[#191919]">
                    {{ $label }}
                    @if($wajib)
                        <span class="text-[#BB080B] font-semibold" aria-hidden="true">*</span>
                    @endif
                </label>
            @else
                <span></span>
            @endif

            @if($tampilkanTombol)
                <button
                    type="button"
                    @click="lintas = !lintas"
                    @disabled($disabled)
                    :aria-pressed="lintas ? 'true' : 'false'"
                    :class="lintas
                        ? 'border-milano bg-milano-subtle text-milano hover:bg-milano-subtle/80'
                        : 'border-slate-warm bg-surface text-carbon hover:border-carbon/40 hover:bg-carrara/60'"
                    class="inline-flex min-h-[32px] shrink-0 items-center gap-1.5 rounded-lg border px-3 py-1 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span x-text="lintas ? 'Prodi Saya' : 'Lintas Prodi'">{{ $mulaiLintas ? 'Prodi Saya' : 'Lintas Prodi' }}</span>
                </button>
            @endif
        </div>
    @endif

    <div class="relative rounded-xl shadow-xs">
        <select
            x-ref="pilih"
            id="{{ $selectId }}"
            name="{{ $name }}"
            @disabled($disabled)
            {{ $attributes->merge([
                'class' => "block w-full appearance-none rounded-xl bg-white px-3.5 py-2.5 pr-10 text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-[#E8E5DF]/60 disabled:text-neutral-500 disabled:cursor-not-allowed ".$borderClasses
            ]) }}
        >
            <option value="" @selected($selectedValue === '') class="text-neutral-400">
                {{ $placeholderAwal }}
            </option>

            @foreach($kelompok as $grup)
                @if($grup['grup'])
                    <optgroup label="{{ $grup['grup'] }}">
                        @foreach($grup['opsi'] as $dosen)
                            <option value="{{ $dosen['id'] }}" @selected($selectedValue === (string) $dosen['id'])>
                                {{ $dosen['label'] }}
                            </option>
                        @endforeach
                    </optgroup>
                @else
                    @foreach($grup['opsi'] as $dosen)
                        <option value="{{ $dosen['id'] }}" @selected($selectedValue === (string) $dosen['id'])>
                            {{ $dosen['label'] }}
                        </option>
                    @endforeach
                @endif
            @endforeach
        </select>

        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>
    </div>

    @if($tampilkanTombol)
        <p
            x-show="lintas && punyaProdi()"
            @if(! $mulaiLintas) x-cloak @endif
            class="mt-1.5 text-xs text-status-info"
        >
            Mode Lintas Prodi aktif — menampilkan dosen dari seluruh program studi.
        </p>
    @endif

    <p
        x-show="kosong()"
        @if(! $pesanKosongAwal) x-cloak @endif
        class="mt-1.5 text-xs text-status-warning"
    >
        @if($tampilkanTombol)
            Belum ada dosen di program studi ini. Aktifkan <strong>Lintas Prodi</strong> bila dosen berasal dari prodi lain.
        @else
            Belum ada dosen aktif yang tersedia.
        @endif
    </p>

    @if($bantuan && !$galat)
        <p class="mt-1.5 text-xs text-neutral-600">{{ $bantuan }}</p>
    @endif

    @if($galat)
        <p class="mt-1.5 text-xs text-[#BB080B] flex items-center gap-1 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            {{ $galat }}
        </p>
    @endif
</div>
