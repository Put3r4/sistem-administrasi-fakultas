@props([
    'peranAktif' => null,
    'tampilanAktif' => null,
])

@php
    $peranAktifKode = \App\Support\MenuHelper::peranAktif();
    $peranAktifNama = \App\Support\MenuHelper::namaPeranAktif($peranAktifKode);
    $tampilanSekarang = session('tampilan_peran');
    $opsi = \App\Support\MenuHelper::daftarEntriPengalih(auth()->user());
    $jumlahOpsi = count($opsi);

    $tampilanTombol = $tampilanSekarang && $tampilanSekarang !== 'Semua Jabatan'
        ? $tampilanSekarang
        : $peranAktifNama;

    $opsiLain = null;
    if ($jumlahOpsi === 2) {
        $opsiLain = collect($opsi)->first(function ($item) use ($tampilanSekarang, $peranAktifKode, $peranAktifNama) {
            if ($tampilanSekarang && $tampilanSekarang !== 'Semua Jabatan') {
                return $item['tampilan'] !== $tampilanSekarang;
            }

            return $item['peran'] !== $peranAktifKode && $item['tampilan'] !== $peranAktifNama;
        }) ?? ($opsi[1] ?? $opsi[0]);
    }
@endphp

@if($jumlahOpsi === 2 && $opsiLain)
    <!-- Jika tepat 2 peran/jabatan: tombol langsung Ganti Akun -->
    <form action="{{ route('pengalih-peran') }}" method="POST" class="inline-block m-0 p-0">
        @csrf
        <input type="hidden" name="peran" value="{{ $opsiLain['peran'] }}">
        <input type="hidden" name="tampilan" value="{{ $opsiLain['tampilan'] }}">
        <button
            type="submit"
            title="Alihkan peran aktif ke {{ $opsiLain['label'] }}"
            class="min-h-[44px] inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] hover:border-[#BB080B]/50 text-xs font-semibold text-[#191919] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
        >
            <svg class="w-3.5 h-3.5 text-[#BB080B] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
            <span>Ganti Akun</span>
            <span class="hidden lg:inline-block px-1.5 py-0.5 rounded bg-[#F0EDE8] text-[10px] font-bold text-neutral-700 border border-[#C9C5BE]/60 max-w-[120px] truncate">
                {{ $opsiLain['label'] }}
            </span>
        </button>
    </form>
@elseif($jumlahOpsi >= 3)
    <!-- Jika >= 3 peran/jabatan: tampilkan dropdown pemilih peran -->
    <div
        x-data="{
            buka: false,
            tampilan: '{{ $tampilanSekarang ?: $peranAktifNama }}',
        }"
        @click.outside="buka = false"
        @keydown.escape.window="buka = false"
        @buka-pengalih-peran.window="buka = true"
        class="relative inline-block text-left"
    >
        <!-- Tombol Trigger Pengalih Peran -->
        <button
            type="button"
            @click="buka = !buka"
            class="min-h-[44px] inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            aria-haspopup="true"
            :aria-expanded="buka"
            title="Alihkan peran atau jabatan aktif"
        >
            <span class="w-2 h-2 rounded-full bg-[#BB080B] shrink-0" aria-hidden="true"></span>
            <span class="truncate max-w-[130px] sm:max-w-none">
                {{ $tampilanTombol }}
            </span>
            <svg class="w-3.5 h-3.5 text-neutral-500 transition-transform duration-150" :class="buka ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>

        <!-- Menu Dropdown Pilihan Peran & Jabatan -->
        <div
            x-show="buka"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
            x-cloak
            class="absolute right-0 z-50 mt-2 w-72 rounded-2xl bg-white border border-[#C9C5BE] shadow-xl overflow-hidden divide-y divide-[#C9C5BE]/60"
        >
            <div class="px-4 py-3 bg-[#E8E5DF]">
                <p class="text-xs font-bold text-[#191919] flex items-center justify-between">
                    <span>Pengalih Peran &amp; Jabatan</span>
                    <span class="text-[10px] bg-[#BB080B]/10 text-[#BB080B] px-1.5 py-0.5 rounded font-semibold">Aktif Riil</span>
                </p>
                <p class="text-[11px] text-neutral-600 mt-1 leading-relaxed">
                    Pilih peran atau jabatan untuk mengalihkan hak akses dan tampilan menu secara langsung.
                </p>
            </div>

            <!-- Daftar Opsi Peran/Jabatan -->
            <div class="p-2 space-y-1 max-h-72 overflow-y-auto">
                @foreach($opsi as $item)
                    @php
                        $isTerpilih = ($tampilanTombol === $item['tampilan']) || (! $tampilanSekarang && $item['peran'] === $peranAktifKode && $item['jenis'] === 'dasar');
                    @endphp
                    <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0 p-0">
                        @csrf
                        <input type="hidden" name="peran" value="{{ $item['peran'] }}">
                        <input type="hidden" name="tampilan" value="{{ $item['tampilan'] }}">
                        <button
                            type="submit"
                            class="w-full min-h-[44px] text-left px-3 py-2 rounded-xl text-xs font-medium transition-colors flex items-center justify-between focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $isTerpilih ? 'bg-[#FDE8E8] text-[#BB080B] font-semibold' : 'text-[#191919] hover:bg-[#E8E5DF]' }}"
                        >
                            <div class="truncate pr-2">
                                <span class="block leading-snug">{{ $item['label'] }}</span>
                            </div>
                            @if($isTerpilih)
                                <span class="text-[#BB080B] shrink-0">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            @endif
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
@endif
