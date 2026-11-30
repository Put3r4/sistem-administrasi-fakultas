<x-layouts.publik>
    <x-slot:title>Tentang Fakultas Rekayasa Sistem UTS - Visi, Misi & Struktur Organisasi</x-slot:title>

    @php
        $visiMisi = \App\Support\DataDummyUi::visiMisi();
        $struktur = \App\Support\DataDummyUi::strukturOrganisasi();
        $adaTabelStatis = \Illuminate\Support\Facades\Schema::hasTable('halaman_statis');
        $halamanVisiMisi = $halamanVisiMisi ?? ($adaTabelStatis ? \App\Models\HalamanStatis::where('slug', 'visi-misi')->first() : null);
        $halamanStruktur = $halamanStruktur ?? ($adaTabelStatis ? \App\Models\HalamanStatis::where('slug', 'struktur-organisasi')->first() : null);
        $tabAwal = request()->query('tab', 'visi-misi') === 'struktur' ? 'struktur' : 'visi-misi';

        $teksVisi = $halamanVisiMisi?->ekstrakVisi() ?? $visiMisi['visi'];
        $daftarMisi = $visiMisi['misi'];
        if ($halamanVisiMisi?->sudahDisunting()) {
            $misiKustom = $halamanVisiMisi->ekstrakMisi();
            if (! empty($misiKustom)) {
                $daftarMisi = $misiKustom;
            }
        }

        $tampilkanStrukturKustom = $halamanStruktur !== null
            && $halamanStruktur->sudahDisunting()
            && (! empty(trim((string) $halamanStruktur->isi)) || ! empty($halamanStruktur->gambar));
    @endphp

    <div 
        x-data="{ tabAktif: '{{ $tabAwal }}' }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-8 sm:space-y-10"
    >
        <!-- Header Halaman -->
        <div class="border-b border-[#C9C5BE] pb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Profil Institusi</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                    Tentang Fakultas Rekayasa Sistem
                </h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1 max-w-2xl">
                    Landasan mutu pendidikan rekayasa, arah strategis, dan tata pamong kepemimpinan di Universitas Teknologi Sumbawa.
                </p>
            </div>

            <!-- Tab Switcher Internal (Min 44px Touch Target) -->
            <div class="inline-flex p-1 rounded-xl bg-[#E8E5DF] border border-[#C9C5BE] shrink-0 self-start md:self-auto">
                <button 
                    type="button" 
                    @click="tabAktif = 'visi-misi'"
                    :class="tabAktif === 'visi-misi' ? 'bg-white text-[#BB080B] shadow-2xs font-bold' : 'text-[#191919] hover:text-[#BB080B] font-medium'"
                    class="min-h-[44px] px-4 py-2 rounded-lg text-xs transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Visi, Misi & Tujuan
                </button>
                <button 
                    type="button" 
                    @click="tabAktif = 'struktur'"
                    :class="tabAktif === 'struktur' ? 'bg-white text-[#BB080B] shadow-2xs font-bold' : 'text-[#191919] hover:text-[#BB080B] font-medium'"
                    class="min-h-[44px] px-4 py-2 rounded-lg text-xs transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Struktur Organisasi
                </button>
            </div>
        </div>

        <!-- TAB 1: VISI, MISI & TUJUAN -->
        <div x-show="tabAktif === 'visi-misi'" x-transition class="space-y-10 sm:space-y-12">
            <!-- Kotak Visi Utama -->
            <div class="relative bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-12 shadow-xs overflow-hidden">
                <div class="absolute top-0 left-0 w-2 h-full bg-[#BB080B]"></div>
                <div class="max-w-3xl space-y-4">
                    <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Visi Utama Fakultas</span>
                    <blockquote class="text-lg sm:text-2xl lg:text-3xl font-extrabold text-[#191919] leading-snug">
                        &ldquo;{{ $teksVisi }}&rdquo;
                    </blockquote>
                    <div class="pt-2 flex flex-wrap items-center gap-2 sm:gap-3 text-xs text-[#66625C]">
                        <span class="font-semibold text-[#191919]">Surat Keputusan Dekan</span>
                        <span>&bull;</span>
                        <span>{{ $visiMisi['pengesahan']['pejabat'] }} (NIDN: {{ $visiMisi['pengesahan']['nidn'] }})</span>
                        <span>&bull;</span>
                        <span>{{ $visiMisi['pengesahan']['tanggal'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Definisi 5 Kata Kunci Visi -->
            <div class="space-y-5">
                <div class="border-b border-[#C9C5BE] pb-3">
                    <h2 class="text-lg sm:text-xl font-bold text-[#191919]">Definisi Kata Kunci Visi</h2>
                    <p class="text-xs text-[#66625C] mt-0.5">Penjabaran operasional nilai dan arah pengembangan teknologi institusi.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-5">
                    @foreach($visiMisi['kata_kunci'] as $idx => $item)
                        <div class="col-span-1 {{ $idx === 4 ? 'md:col-span-2 md:max-w-md md:mx-auto w-full' : 'md:col-span-1' }} {{ $idx < 3 ? 'lg:col-span-2' : ($idx === 3 ? 'lg:col-span-2 lg:col-start-2' : 'lg:col-span-2') }} bg-white rounded-2xl border border-[#C9C5BE] p-5 sm:p-6 shadow-2xs space-y-3 flex flex-col justify-between">
                            <div>
                                <span class="w-7 h-7 rounded-lg bg-[#BB080B]/10 text-[#BB080B] font-bold text-xs flex items-center justify-center mb-3">
                                    0{{ $idx + 1 }}
                                </span>
                                <h3 class="text-sm sm:text-base font-bold text-[#191919]">
                                    {{ $item['istilah'] }}
                                </h3>
                                <p class="text-xs text-[#403E3B] mt-2 leading-relaxed">
                                    {{ $item['makna'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Misi dan Tujuan (2 Kolom Sejajar) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8">
                <!-- 5 Misi -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 sm:p-7 shadow-xs space-y-5">
                    <div class="border-b border-[#C9C5BE] pb-3 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#BB080B]"></span>
                        <h2 class="text-base sm:text-lg font-bold text-[#191919]">Misi Fakultas ({{ count($daftarMisi) }} Poin)</h2>
                    </div>

                    <ol class="space-y-3.5">
                        @foreach($daftarMisi as $idx => $misi)
                            <li class="flex items-start gap-3 text-xs sm:text-sm text-[#191919] leading-relaxed">
                                <span class="w-6 h-6 rounded-full bg-[#E8E5DF] text-[#191919] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 font-mono">
                                    {{ $idx + 1 }}
                                </span>
                                <span>{{ $misi }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <!-- 5 Tujuan -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 sm:p-7 shadow-xs space-y-5">
                    <div class="border-b border-[#C9C5BE] pb-3 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#BB080B]"></span>
                        <h2 class="text-base sm:text-lg font-bold text-[#191919]">Tujuan Strategis (5 Poin)</h2>
                    </div>

                    <ol class="space-y-3.5">
                        @foreach($visiMisi['tujuan'] as $idx => $tujuan)
                            <li class="flex items-start gap-3 text-xs sm:text-sm text-[#191919] leading-relaxed">
                                <span class="w-6 h-6 rounded-full bg-[#BB080B] text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 font-mono">
                                    {{ $idx + 1 }}
                                </span>
                                <span>{{ $tujuan }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>

        <!-- TAB 2: STRUKTUR ORGANISASI (BAGAN VISUAL RESMI) -->
        <div x-show="tabAktif === 'struktur'" x-transition class="space-y-6 sm:space-y-8">
            @if($tampilkanStrukturKustom)
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs prose max-w-none text-[#191919] leading-relaxed">
                    @if($halamanStruktur->gambar)
                        <div class="mb-6 rounded-2xl overflow-hidden border border-[#C9C5BE]">
                            <img src="{{ $halamanStruktur->gambar_url }}" alt="{{ $halamanStruktur->judul }}" class="w-full object-cover">
                        </div>
                    @endif
                    @if(! empty(trim((string) $halamanStruktur->isi)))
                        {!! $halamanStruktur->renderMarkdown() !!}
                    @endif
                </div>
            @else
                <!-- Informasi Panduan Garis Bagan -->
                <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-[#191919]">Petunjuk Relasi Bagan Organisasi:</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 sm:gap-6">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-0.5 bg-[#191919] inline-block"></span>
                            <span class="font-medium text-[#191919]">Garis Komando (Tegas Hitam)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-8 border-b-2 border-dashed border-[#BB080B] inline-block"></span>
                            <span class="font-medium text-[#BB080B]">Garis Koordinasi (Putus-Putus Merah)</span>
                        </div>
                    </div>
                </div>

                <!-- Bagan Visual Bertingkat -->
                <div class="bg-[#F0EDE8] rounded-3xl border border-[#C9C5BE] p-6 lg:p-10 shadow-xs space-y-8 overflow-x-auto">
                    <div class="min-w-[700px] max-w-4xl mx-auto space-y-8">
                        
                        <!-- Level 1: Senat & Dekan (Hubungan Koordinasi Garis Putus-Putus Merah) -->
                        <div class="grid grid-cols-2 gap-8 items-center relative">
                            <!-- Senat Fakultas -->
                            <div class="bg-white rounded-2xl border-2 border-dashed border-[#BB080B] p-5 shadow-xs text-center relative">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#BB080B]">Badan Pertimbangan</span>
                                <h3 class="text-sm font-bold text-[#191919] mt-0.5">{{ $struktur['senat']['nama'] }}</h3>
                                <p class="text-[11px] text-[#66625C] mt-1">{{ $struktur['senat']['jabatan'] }}</p>
                            </div>

                            <!-- Garis Koordinasi Horizontal Antara Senat & Dekan -->
                            <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-10 px-2 py-0.5 rounded-full bg-white border border-[#BB080B] text-[9px] font-bold text-[#BB080B]">
                                Koordinasi
                            </div>

                            <!-- Dekan -->
                            <div class="bg-white rounded-2xl border-2 border-[#191919] p-5 shadow-xs text-center relative">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#BB080B]">Pimpinan Utama</span>
                                <h3 class="text-base font-extrabold text-[#191919] mt-0.5">{{ $struktur['pimpinan']['dekan']['nama'] }}</h3>
                                <p class="text-xs font-semibold text-[#191919]">{{ $struktur['pimpinan']['dekan']['jabatan'] }}</p>
                                <p class="text-[10px] text-[#66625C] font-mono mt-0.5">NIDN. {{ $struktur['pimpinan']['dekan']['nidn'] }}</p>
                            </div>
                        </div>

                        <!-- Garis Komando Vertikal ke Wakil Dekan -->
                        <div class="flex justify-end pr-[25%] -my-4">
                            <div class="w-0.5 h-10 bg-[#191919]"></div>
                        </div>

                        <!-- Level 2: Wakil Dekan -->
                        <div class="flex justify-end pr-[10%]">
                            <div class="w-full max-w-sm bg-white rounded-2xl border-2 border-[#191919] p-5 shadow-xs text-center">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#BB080B]">Wakil Pimpinan</span>
                                <h3 class="text-sm font-bold text-[#191919] mt-0.5">{{ $struktur['pimpinan']['wakil_dekan']['nama'] }}</h3>
                                <p class="text-xs font-semibold text-[#191919]">{{ $struktur['pimpinan']['wakil_dekan']['jabatan'] }}</p>
                            </div>
                        </div>

                        <!-- Garis Komando Pembagi ke Unit Manajemen & UPMF -->
                        <div class="relative py-2">
                            <div class="w-full h-0.5 bg-[#191919]"></div>
                            <div class="absolute left-1/2 -top-4 w-0.5 h-4 bg-[#191919]"></div>
                        </div>

                        <!-- Level 3: Unit Penjamin Mutu & Manajer -->
                        <div class="grid grid-cols-3 gap-4">
                            @foreach($struktur['unit_manajemen'] as $unit)
                                <div class="bg-white rounded-xl border border-[#191919] p-4 text-center shadow-2xs">
                                    <span class="text-[10px] font-semibold text-[#BB080B] block">{{ $unit['bidang'] }}</span>
                                    <h4 class="text-xs font-bold text-[#191919] mt-1">{{ $unit['nama'] }}</h4>
                                    <p class="text-[11px] text-[#403E3B] mt-0.5">{{ $unit['jabatan'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <!-- Garis Komando Menuju Program Studi -->
                        <div class="relative py-2">
                            <div class="w-full h-0.5 bg-[#191919]"></div>
                            <div class="absolute left-1/2 -top-4 w-0.5 h-4 bg-[#191919]"></div>
                        </div>

                        <!-- Level 4: 4 Program Studi & Laboratorium -->
                        <div class="space-y-4">
                            <div class="text-center">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#191919] bg-[#E8E5DF] px-3.5 py-1.5 rounded-full border border-[#C9C5BE]">
                                    Unsur Pelaksana Akademik (4 Program Studi)
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                                @foreach($struktur['program_studi'] as $prodi)
                                    <div class="bg-white rounded-xl border border-[#C9C5BE] p-3 text-center shadow-2xs flex flex-col justify-between">
                                        <div>
                                            <span class="w-6 h-6 rounded-md bg-[#BB080B] text-white font-bold text-[10px] flex items-center justify-center mx-auto mb-1.5">
                                                {{ $prodi['kode'] }}
                                            </span>
                                            <h5 class="text-xs font-bold text-[#191919] leading-tight">{{ $prodi['prodi'] }}</h5>
                                        </div>
                                        <div class="pt-2 mt-2 border-t border-[#C9C5BE]/50 text-[10px] space-y-1">
                                            <div>
                                                <span class="text-[#66625C] block text-[9px]">Ketua:</span>
                                                <span class="font-medium text-[#191919]">{{ $prodi['kaprodi'] }}</span>
                                            </div>
                                            @if($prodi['sekprodi'] !== '-')
                                                <div>
                                                    <span class="text-[#66625C] block text-[9px]">Sekretaris:</span>
                                                    <span class="font-medium text-[#191919]">{{ $prodi['sekprodi'] }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Level 5: Kepala Laboratorium & Unsur Pelaksana Terbawah -->
                        <div class="pt-4 border-t border-[#C9C5BE] space-y-4">
                            <div class="bg-white rounded-xl border border-dashed border-[#191919] p-4 text-center max-w-md mx-auto">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#BB080B]">Fasilitas Praktikum</span>
                                <h4 class="text-xs font-bold text-[#191919] mt-0.5">{{ $struktur['laboratorium']['nama'] }}</h4>
                                <p class="text-[11px] text-[#66625C]">{{ $struktur['laboratorium']['jabatan'] }}</p>
                            </div>

                            <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
                                @foreach($struktur['pelaksana'] as $pelaksana)
                                    <span class="px-3 py-1.5 rounded-lg bg-[#E8E5DF] text-[#191919] text-xs font-semibold border border-[#C9C5BE]">
                                        {{ $pelaksana }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.publik>
