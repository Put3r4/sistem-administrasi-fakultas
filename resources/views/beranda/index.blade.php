<x-layouts.publik>
    <x-slot:title>Satu Pintu Layanan Administrasi</x-slot:title>

    @php
        $statistik = \App\Support\DataDummyUi::statistikBeranda();
        $caraKerja = \App\Support\DataDummyUi::caraKerja();
        $kelompokLayanan = \App\Support\DataDummyUi::kelompokLayanan();
        $ringkasanKalender = \App\Support\DataDummyUi::ringkasanKalender();
        $strukturRingkas = \App\Support\DataDummyUi::strukturOrganisasi();

        /*
        |--------------------------------------------------------------------------
        | Konfigurasi Terpusat Pejabat Pimpinan Fakultas (Dekanat FRS UTS)
        | Ubah teks label, jabatan, kutipan sambutan, atau aset foto di sini.
        |--------------------------------------------------------------------------
        */
        $pimpinanFakultas = [
            'dekan' => [
                'jabatan' => 'Dekan',
                'gelar_jabatan' => 'Dekan Fakultas Rekayasa Sistem',
                'nama' => 'Muhamad Hidayat, Ph.D',
                'nidn' => '0803097102',
                'foto_png' => asset('images/pimpinan/dekan.png'),
                'foto_webp' => asset('images/pimpinan/dekan.webp'),
                'alt' => 'Foto Dekan Fakultas Rekayasa Sistem',
                'kutipan' => 'Mengembangkan talenta rekayasa sistem yang adaptif, berintegritas, dan berdaya saing global melalui transformasi administrasi digital terpadu.',
                'fokus' => 'Transformasi Digital & Tata Kelola Unggul'
            ],
            'wakil_dekan' => [
                'jabatan' => 'Wakil Dekan',
                'gelar_jabatan' => 'Wakil Dekan Bidang Akademik & Kemahasiswaan',
                'nama' => 'Ulfaturrahmi, S.T., M.T.',
                'nidn' => '0807039002',
                'foto_png' => asset('images/pimpinan/wakil-dekan.png'),
                'foto_webp' => asset('images/pimpinan/wakil-dekan.webp'),
                'alt' => 'Foto Wakil Dekan Fakultas Rekayasa Sistem',
                'kutipan' => 'Mendorong ekosistem riset terapan, tata kelola akademik yang akuntabel, dan kolaborasi strategis lintas sektor untuk kemajuan Sumbawa dan Nusantara.',
                'fokus' => 'Akademik, Riset, Kerjasama & Kemahasiswaan'
            ],
        ];
    @endphp

    <!-- 1. HERO SECTION DENGAN EFEK MOTION PIMPINAN (DEPTH & PARALLAX) -->
    <section id="hero-section" class="relative overflow-hidden pt-8 pb-12 sm:pt-12 sm:pb-16 lg:pt-14 lg:pb-16 border-b border-[#C9C5BE]/60 bg-[#F0EDE8]">
        <!-- Latar Belakang Halus Gradien Radial Carrara -> Chalk -->
        <div class="absolute inset-0 pointer-events-none bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-white/40 via-[#F0EDE8] to-[#E8E5DF]/70"></div>

        <!-- LAPISAN 0 (z-0): TEKS RAKSASA REKAYASA SISTEM DI BELAKANG FOTO -->
        <div id="hero-marquee-container" class="absolute inset-x-0 bottom-4 sm:bottom-8 lg:bottom-4 z-0 pointer-events-none select-none overflow-hidden opacity-0" aria-hidden="true">
            <div id="hero-marquee-track" class="flex whitespace-nowrap will-change-transform">
                <span class="text-[18vw] sm:text-[19vw] lg:text-[20vw] font-black uppercase tracking-tight text-[#E8E5DF] leading-none drop-shadow-xs px-8">
                    REKAYASA SISTEM · REKAYASA SISTEM ·&nbsp;
                </span>
                <span class="text-[18vw] sm:text-[19vw] lg:text-[20vw] font-black uppercase tracking-tight text-[#E8E5DF] leading-none drop-shadow-xs px-8">
                    REKAYASA SISTEM · REKAYASA SISTEM ·&nbsp;
                </span>
            </div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-end">
                <!-- Sisi Kiri: Teks Sambutan & Tombol Aksi (Layer z-20 di atas) -->
                <div id="hero-content-text" class="lg:col-span-6 lg:pb-8 space-y-6 z-20">
                    <!-- Judul Besar Manfaat -->
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#191919] tracking-tight leading-[1.15]">
                        Satu pintu untuk seluruh <span class="text-[#BB080B] relative inline-block">administrasi fakultas
                            <svg class="absolute -bottom-1 left-0 w-full text-[#BB080B]/30" height="6" viewBox="0 0 100 6" preserveAspectRatio="none"><path d="M0,4 Q50,0 100,4" stroke="currentColor" stroke-width="2.5" fill="none"/></svg>
                        </span>
                    </h1>

                    <!-- Subjudul Singkat (Bersih Tanpa Kalimat Google Form) -->
                    <p class="text-sm sm:text-base lg:text-lg text-[#403E3B] leading-relaxed max-w-xl">
                        Ajukan surat pengantar, izin riset, persetujuan bimbingan, cuti studi, hingga pendaftaran yudisium dalam satu sistem terintegrasi dengan validasi QR Code resmi.
                    </p>

                    <!-- Tombol Aksi Utama (Tetap Menggunakan Tombol yang Ada) -->
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a 
                            href="{{ route('login') }}" 
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 shadow-xs group"
                        >
                            <span>Masuk untuk mengajukan</span>
                            <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                        <a 
                            id="katalog-layanan"
                            href="{{ route('layanan') }}" 
                            class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-semibold rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] hover:border-[#403E3B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                            <span>Lihat katalog layanan</span>
                        </a>
                    </div>
                </div>

                <!-- Sisi Kanan: Foto Pimpinan Interaktif Berdampingan & Quotes Dinamis -->
                <div 
                    x-data="{ dekanAktif: false, wadekAktif: false }" 
                    class="lg:col-span-6 flex flex-col justify-end relative z-10 space-y-3 sm:space-y-4 pt-4 lg:pt-0"
                >
                    <!-- Dua Foto Pimpinan Berdampingan (Bisa Diklik Mandiri untuk Buka/Tutup Quotes) -->
                    <div id="hero-photos-wrap" class="relative flex items-end justify-center gap-3 sm:gap-5 w-full">
                        <!-- Kartu Tombol Dekan -->
                        <button 
                            type="button" 
                            @click="dekanAktif = !dekanAktif"
                            :aria-expanded="dekanAktif"
                            aria-controls="quotes-dekan"
                            class="group relative flex flex-col items-center flex-1 max-w-[210px] sm:max-w-[250px] p-2.5 rounded-2xl transition-all duration-200 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            :class="dekanAktif ? 'bg-white shadow-md border-2 border-[#BB080B]' : 'bg-white/40 hover:bg-white/80 border border-[#C9C5BE]/60 hover:border-[#BB080B]/60'"
                            aria-label="Pilih Dekan Fakultas Rekayasa Sistem"
                        >
                            <!-- Blok Milano Red di Belakang Foto saat aktif -->
                            <div 
                                class="hero-red-block absolute inset-x-2 bottom-0 h-4/5 rounded-t-xl transition-all duration-300 pointer-events-none origin-bottom"
                                :class="dekanAktif ? 'bg-[#BB080B]/15' : 'bg-transparent'"
                            ></div>
                            
                            <!-- Foto Cutout Dekan Terpotong Rapi di Bawah -->
                            <picture class="relative z-10 block overflow-hidden rounded-b-none">
                                <source srcset="{{ $pimpinanFakultas['dekan']['foto_webp'] }}" type="image/webp">
                                <img 
                                    src="{{ $pimpinanFakultas['dekan']['foto_png'] }}" 
                                    alt="{{ $pimpinanFakultas['dekan']['alt'] }}" 
                                    width="1086" 
                                    height="1448" 
                                    fetchpriority="high"
                                    decoding="async" 
                                    class="hero-pimpinan-photo w-full h-auto object-contain drop-shadow-md select-none pointer-events-none transition-transform duration-300 group-hover:scale-[1.02]"
                                >
                            </picture>

                            <!-- Label Dekan di Bawah Foto (Layer z-20) -->
                            <div class="relative z-20 mt-2 text-center flex flex-col items-center w-full">
                                <div 
                                    class="hero-accent-line h-0.5 mb-1.5 transition-all duration-200 origin-center"
                                    :class="dekanAktif ? 'w-12 bg-[#BB080B]' : 'w-8 bg-[#C9C5BE] group-hover:bg-[#BB080B]'"
                                ></div>
                                <span 
                                    class="hero-pimpinan-label text-xs sm:text-sm font-bold tracking-[0.25em] uppercase block transition-colors"
                                    :class="dekanAktif ? 'text-[#BB080B]' : 'text-[#66625C] group-hover:text-[#191919]'"
                                >
                                    {{ $pimpinanFakultas['dekan']['jabatan'] }}
                                </span>
                            </div>
                        </button>

                        <!-- Kartu Tombol Wakil Dekan -->
                        <button 
                            type="button" 
                            @click="wadekAktif = !wadekAktif"
                            :aria-expanded="wadekAktif"
                            aria-controls="quotes-wadek"
                            class="group relative flex flex-col items-center flex-1 max-w-[210px] sm:max-w-[250px] p-2.5 rounded-2xl transition-all duration-200 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            :class="wadekAktif ? 'bg-white shadow-md border-2 border-[#191919]' : 'bg-white/40 hover:bg-white/80 border border-[#C9C5BE]/60 hover:border-[#191919]/60'"
                            aria-label="Pilih Wakil Dekan Fakultas Rekayasa Sistem"
                        >
                            <!-- Blok Milano Red di Belakang Foto saat aktif -->
                            <div 
                                class="hero-red-block absolute inset-x-2 bottom-0 h-4/5 rounded-t-xl transition-all duration-300 pointer-events-none origin-bottom"
                                :class="wadekAktif ? 'bg-[#191919]/10' : 'bg-transparent'"
                            ></div>
                            
                            <!-- Foto Cutout Wakil Dekan Terpotong Rapi di Bawah -->
                            <picture class="relative z-10 block overflow-hidden rounded-b-none">
                                <source srcset="{{ $pimpinanFakultas['wakil_dekan']['foto_webp'] }}" type="image/webp">
                                <img 
                                    src="{{ $pimpinanFakultas['wakil_dekan']['foto_png'] }}" 
                                    alt="{{ $pimpinanFakultas['wakil_dekan']['alt'] }}" 
                                    width="1086" 
                                    height="1448" 
                                    fetchpriority="high"
                                    decoding="async" 
                                    class="hero-pimpinan-photo w-full h-auto object-contain drop-shadow-md select-none pointer-events-none transition-transform duration-300 group-hover:scale-[1.02]"
                                >
                            </picture>

                            <!-- Label Wakil Dekan di Bawah Foto (Layer z-20) -->
                            <div class="relative z-20 mt-2 text-center flex flex-col items-center w-full">
                                <div 
                                    class="hero-accent-line h-0.5 mb-1.5 transition-all duration-200 origin-center"
                                    :class="wadekAktif ? 'w-12 bg-[#191919]' : 'w-8 bg-[#C9C5BE] group-hover:bg-[#191919]'"
                                ></div>
                                <span 
                                    class="hero-pimpinan-label text-xs sm:text-sm font-bold tracking-[0.25em] uppercase block transition-colors"
                                    :class="wadekAktif ? 'text-[#191919]' : 'text-[#66625C] group-hover:text-[#191919]'"
                                >
                                    {{ $pimpinanFakultas['wakil_dekan']['jabatan'] }}
                                </span>
                            </div>
                        </button>
                    </div>

                    <!-- Area Quotes Dinamis (Tampil saat salah satu atau keduanya terbuka) -->
                    <div 
                        x-show="dekanAktif || wadekAktif" 
                        x-cloak
                        x-transition:enter="transition ease-out duration-300" 
                        x-transition:enter-start="opacity-0 -translate-y-2 scale-98" 
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 -translate-y-2 scale-98"
                        class="w-full relative z-20 pt-2"
                    >
                        <div 
                            class="grid gap-3 transition-all duration-300"
                            :class="(dekanAktif && wadekAktif) ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1'"
                        >
                            <!-- Quotes Dekan -->
                            <div 
                                id="quotes-dekan"
                                x-show="dekanAktif" 
                                x-cloak
                                x-transition:enter="transition ease-out duration-250" 
                                x-transition:enter-start="opacity-0 scale-95" 
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="relative bg-white/95 backdrop-blur-xs rounded-2xl border-2 border-[#BB080B]/40 p-4 shadow-sm flex flex-col justify-between"
                            >
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2 border-b border-[#C9C5BE]/60 pb-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-2 h-2 rounded-full bg-[#BB080B] shrink-0"></span>
                                                <h4 class="text-xs sm:text-sm font-bold text-[#191919] truncate">{{ $pimpinanFakultas['dekan']['nama'] }}</h4>
                                            </div>
                                            <p class="text-[10px] sm:text-xs text-[#66625C] font-mono truncate">NIDN. {{ $pimpinanFakultas['dekan']['nidn'] }}</p>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#BB080B]/10 text-[#BB080B] border border-[#BB080B]/20">
                                                {{ $pimpinanFakultas['dekan']['jabatan'] }}
                                            </span>
                                            <button 
                                                type="button" 
                                                @click="dekanAktif = false"
                                                class="text-[#66625C] hover:text-[#BB080B] p-1 rounded-lg hover:bg-[#F0EDE8] transition-colors"
                                                aria-label="Tutup kutipan Dekan"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <blockquote class="text-xs sm:text-[13px] text-[#403E3B] italic leading-relaxed pl-2.5 border-l-2 border-[#BB080B]">
                                        “{{ $pimpinanFakultas['dekan']['kutipan'] }}”
                                    </blockquote>
                                </div>
                            </div>

                            <!-- Quotes Wakil Dekan -->
                            <div 
                                id="quotes-wadek"
                                x-show="wadekAktif" 
                                x-cloak 
                                x-transition:enter="transition ease-out duration-250" 
                                x-transition:enter-start="opacity-0 scale-95" 
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="relative bg-white/95 backdrop-blur-xs rounded-2xl border-2 border-[#191919]/30 p-4 shadow-sm flex flex-col justify-between"
                            >
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-2 border-b border-[#C9C5BE]/60 pb-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-2 h-2 rounded-full bg-[#191919] shrink-0"></span>
                                                <h4 class="text-xs sm:text-sm font-bold text-[#191919] truncate">{{ $pimpinanFakultas['wakil_dekan']['nama'] }}</h4>
                                            </div>
                                            <p class="text-[10px] sm:text-xs text-[#66625C] font-mono truncate">NIDN. {{ $pimpinanFakultas['wakil_dekan']['nidn'] }}</p>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#191919]/10 text-[#191919] border border-[#191919]/20">
                                                {{ $pimpinanFakultas['wakil_dekan']['jabatan'] }}
                                            </span>
                                            <button 
                                                type="button" 
                                                @click="wadekAktif = false"
                                                class="text-[#66625C] hover:text-[#BB080B] p-1 rounded-lg hover:bg-[#F0EDE8] transition-colors"
                                                aria-label="Tutup kutipan Wakil Dekan"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <blockquote class="text-xs sm:text-[13px] text-[#403E3B] italic leading-relaxed pl-2.5 border-l-2 border-[#191919]">
                                        “{{ $pimpinanFakultas['wakil_dekan']['kutipan'] }}”
                                    </blockquote>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. ORBIT FAKULTAS: LAYANAN + PROGRAM STUDI -->
    <section
        id="orbit-fakultas"
        class="border-b border-[#C9C5BE] bg-white py-10 sm:py-12 lg:py-14 shadow-2xs overflow-hidden"
        aria-labelledby="orbit-fakultas-judul"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-center">
                <!-- Panel Angka (mobile di atas) -->
                <div class="order-1 lg:order-2 space-y-6">
                    <div>
                        <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Ekosistem FRS</span>
                        <h2 id="orbit-fakultas-judul" class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                            Satu Pintu Digital untuk Seluruh FRS
                        </h2>
                        <p class="text-xs sm:text-sm text-[#403E3B] mt-2 leading-relaxed max-w-md">
                            Administrasi digital yang menghubungkan seluruh layanan fakultas dengan empat prodi di bawah FRS UTS.
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <div class="orbit-stat rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/70 p-4 sm:p-5">
                            <p class="flex items-baseline gap-1">
                                <span
                                    class="orbit-count text-3xl sm:text-4xl font-extrabold text-[#191919] tabular-nums font-mono"
                                    data-target="{{ $statistik['layanan']['nilai'] }}"
                                >{{ $statistik['layanan']['nilai'] }}</span>
                            </p>
                            <p class="text-xs sm:text-sm font-semibold text-[#191919] mt-1">{{ $statistik['layanan']['label'] }}</p>
                            <p class="text-[11px] sm:text-xs text-[#66625C] mt-0.5">{{ $statistik['layanan']['keterangan'] }}</p>
                        </div>
                        <div class="orbit-stat rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/70 p-4 sm:p-5">
                            <p class="flex items-baseline gap-1">
                                <span
                                    class="orbit-count text-3xl sm:text-4xl font-extrabold text-[#191919] tabular-nums font-mono"
                                    data-target="{{ $statistik['program_studi']['nilai'] }}"
                                >{{ $statistik['program_studi']['nilai'] }}</span>
                                <span class="text-sm sm:text-base font-bold text-[#BB080B]">Prodi</span>
                            </p>
                            <p class="text-xs sm:text-sm font-semibold text-[#191919] mt-1">{{ $statistik['program_studi']['label'] }}</p>
                            <p class="text-[11px] sm:text-xs text-[#66625C] mt-0.5">{{ $statistik['program_studi']['keterangan'] }}</p>
                        </div>
                    </div>

                    <div>
                        <a
                            href="{{ route('layanan') }}"
                            class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-sm font-bold hover:bg-[#9A0609] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                        >
                            Lihat katalog layanan
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Visual Orbit -->
                <div
                    class="orbit-stage order-2 lg:order-1 relative mx-auto w-full max-w-[380px] sm:max-w-[440px] aspect-square"
                    role="img"
                    aria-label="Diagram orbit Fakultas Rekayasa Sistem dengan empat program studi"
                    data-orbit-stage
                >
                    <!-- Halo glow inti -->
                    <div class="orbit-core-glow absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-0 w-36 h-36 sm:w-40 sm:h-40 rounded-full bg-[#BB080B]/15 blur-2xl pointer-events-none" aria-hidden="true"></div>

                    <!-- Cincin orbit -->
                    <div class="orbit-ring-outer absolute inset-[8%] rounded-full border border-dashed border-[#C9C5BE]/80 pointer-events-none origin-center"></div>
                    <div class="orbit-ring-inner absolute inset-[22%] rounded-full border border-[#C9C5BE]/70 pointer-events-none origin-center"></div>

                    <!-- Node prodi (mulai dari pusat; radius dianimasikan via JS) -->
                    <div class="orbit-prodi-ring absolute inset-0 will-change-transform" data-orbit-ring>
                        @foreach($statistik['prodi'] as $idx => $prodi)
                            @php $sudut = ($idx * 90) - 90; @endphp
                            <div
                                class="orbit-prodi-node absolute left-1/2 top-1/2 z-20 w-[4.75rem] h-[4.75rem] sm:w-20 sm:h-20"
                                data-orbit-angle="{{ $sudut }}"
                                data-orbit-radius="36"
                            >
                                <button
                                    type="button"
                                    class="orbit-prodi-label group w-full h-full flex flex-col items-center justify-center rounded-full bg-white border-2 border-[#191919] shadow-sm px-1 transition-colors hover:border-[#BB080B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 focus-visible:border-[#BB080B]"
                                    data-prodi-kode="{{ $prodi['kode'] }}"
                                    aria-label="Program Studi {{ $prodi['nama'] }}"
                                >
                                    <span class="text-[10px] sm:text-xs font-extrabold text-[#BB080B] tracking-wide leading-none">{{ $prodi['kode'] }}</span>
                                    <span class="text-[9px] sm:text-[10px] font-semibold text-[#66625C] leading-[1.1] text-center mt-0.5 px-0.5">{{ $prodi['nama'] }}</span>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <!-- Inti FRS -->
                    <div class="orbit-core absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-10 flex flex-col items-center justify-center w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-[#191919] text-white shadow-md border-4 border-[#BB080B]">
                        <span class="text-lg sm:text-xl font-extrabold tracking-tight">FRS</span>
                        <span class="text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider text-white/70">UTS</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. CARA KERJA DALAM EMPAT LANGKAH -->
    <section class="py-14 sm:py-16 lg:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Alur Pelayanan Digital</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                Empat Langkah Mudah Administrasi
            </h2>
            <p class="text-xs sm:text-sm text-[#403E3B] mt-2 leading-relaxed">
                Tidak ada lagi antrean berkas fisik atau formulir manual tercecer. Seluruh tahapan diproses tervalidasi dan transparan.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
            @foreach($caraKerja as $idx => $step)
                <div class="relative bg-white rounded-2xl border border-[#C9C5BE] p-6 shadow-2xs hover:border-[#BB080B] transition-all group flex flex-col justify-between">
                    <div>
                        <!-- Nomor Urut -->
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-2xl sm:text-3xl font-extrabold text-[#C9C5BE] group-hover:text-[#BB080B] transition-colors tabular-nums font-mono">
                                {{ $step['langkah'] }}
                            </span>
                            <div class="w-10 h-10 rounded-xl bg-[#E8E5DF] text-[#191919] group-hover:bg-[#BB080B] group-hover:text-white transition-colors flex items-center justify-center">
                                @if($idx === 0)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                @elseif($idx === 1)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                @elseif($idx === 2)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                @endif
                            </div>
                        </div>

                        <!-- Judul & Keterangan -->
                        <h3 class="text-sm sm:text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                            {{ $step['judul'] }}
                        </h3>
                        <p class="text-xs text-[#403E3B] mt-2 leading-relaxed">
                            {{ $step['deskripsi'] }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- 5. RINGKASAN KALENDER AKADEMIK AKTIF -->
    <section class="py-14 sm:py-16 lg:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 lg:p-10 shadow-xs">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 sm:pb-8 border-b border-[#C9C5BE]">
                <div>
                    <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Agenda Akademik Terdekat</span>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight mt-1">
                        Kalender Semester Ganjil 2026/2027
                    </h2>
                    <p class="text-xs text-[#403E3B] mt-1">
                        Berdasarkan SK Dekan Fakultas Rekayasa Sistem No: 026 / UTS.FRS / SK.K / IX / 2026.
                    </p>
                </div>
                <a 
                    href="{{ route('kalender-akademik') }}" 
                    class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] text-xs sm:text-sm font-semibold text-[#191919] hover:bg-[#E8E5DF] hover:border-[#403E3B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <svg class="w-4 h-4 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Buka Kalender Selengkapnya</span>
                </a>
            </div>

            <!-- Tiga Agenda Terdekat -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6 mt-6 sm:mt-8">
                @foreach($ringkasanKalender as $agenda)
                    <div class="p-5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] flex flex-col justify-between">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-mono font-semibold text-[#403E3B]">{{ $agenda['periode'] }}</span>
                                <x-badge :status="$agenda['status_varian']" :label="$agenda['status_label']" ukuran="sm" />
                            </div>
                            <h4 class="text-sm sm:text-base font-bold text-[#191919] leading-snug">
                                {{ $agenda['kegiatan'] }}
                            </h4>
                            <p class="text-xs text-[#403E3B] leading-relaxed">
                                {{ $agenda['keterangan'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 6. BAGAN STRUKTUR ORGANISASI RINGKAS -->
    <section class="py-12 sm:py-14 bg-white border-t border-[#C9C5BE]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-8 sm:mb-10">
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Struktur Pimpinan</span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight mt-1">
                    Tata Kelola Fakultas Rekayasa Sistem
                </h2>
                <p class="text-xs text-[#403E3B] mt-1">
                    Sinergi kepemimpinan Dekanat, Gugus Penjamin Mutu, dan 4 Program Studi.
                </p>
            </div>

            <!-- Visual Bagan Ringkas -->
            <div class="max-w-4xl mx-auto space-y-6">
                <!-- Pucuk Pimpinan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-[#F0EDE8] border-2 border-[#191919] text-center">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B] block">Dekan FRS UTS</span>
                        <p class="text-sm font-bold text-[#191919] mt-0.5">{{ $strukturRingkas['pimpinan']['dekan']['nama'] }}</p>
                        <p class="text-[10px] text-[#66625C] font-mono">NIDN. {{ $strukturRingkas['pimpinan']['dekan']['nidn'] }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-[#F0EDE8] border-2 border-[#191919] text-center">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B] block">Wakil Dekan FRS UTS</span>
                        <p class="text-sm font-bold text-[#191919] mt-0.5">{{ $strukturRingkas['pimpinan']['wakil_dekan']['nama'] }}</p>
                        <p class="text-[10px] text-[#66625C]">Bidang Akademik, Riset & Kerjasama</p>
                    </div>
                </div>

                <!-- 4 Prodi Ringkas -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                    @foreach($strukturRingkas['program_studi'] as $prodiRingkas)
                        <div class="p-3 rounded-lg bg-white border border-[#C9C5BE] text-center">
                            <p class="text-xs font-bold text-[#191919]">{{ $prodiRingkas['prodi'] }}</p>
                            <p class="text-[10px] text-[#66625C] mt-0.5">{{ $prodiRingkas['kaprodi'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="text-center pt-2">
                    <a 
                        href="{{ route('tentang', ['tab' => 'struktur']) }}" 
                        class="min-h-[44px] text-xs font-semibold text-[#BB080B] hover:underline inline-flex items-center gap-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>Lihat Bagan Struktur Lengkap & Garis Koordinasi</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 6.5. FAQ (PERTANYAAN YANG SERING DIAJUKAN) -->
    <section class="py-14 sm:py-16 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Pusat Informasi & Bantuan</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                Pertanyaan yang Sering Diajukan (FAQ)
            </h2>
        </div>

        <div class="space-y-3" x-data="{ buka: null }">
            @php
                $faqs = [
                    [
                        'tanya' => 'Bagaimana cara mengajukan surat pengantar riset, magang, atau observasi?',
                        'jawab' => 'Masuk (login) ke sistem menggunakan akun resmi civitas akademika Anda, pilih menu Katalog Layanan, lengkapi formulir isian dan dokumen persyaratan yang diminta, lalu klik Kirim Pengajuan. Anda dapat memantau progres persetujuan secara real-time dari dasbor.'
                    ],
                    [
                        'tanya' => 'Apakah dokumen digital ber-QR Code dari sistem ini sah tanpa tanda tangan basah?',
                        'jawab' => 'Ya, sah secara hukum institusi. Berdasarkan SK Dekan FRS UTS, setiap dokumen yang terbit melalui sistem dilengkapi kode verifikasi unik dan QR Code bertanda tangan digital resmi yang dapat diverifikasi langsung melalui portal publik.'
                    ],
                    [
                        'tanya' => 'Bagaimana jika pengajuan saya berstatus Perlu Revisi?',
                        'jawab' => 'Jika petugas Tata Usaha meminta perbaikan berkas atau informasi, status pengajuan akan berubah menjadi Perlu Revisi disertai catatan perbaikan. Anda cukup membuka detail tiket pengajuan di dasbor, memperbaiki bagian terkait, dan mengirimkannya kembali tanpa perlu membuat tiket baru.'
                    ],
                    [
                        'tanya' => 'Bagaimana prosedur peminjaman ruangan seminar atau laboratorium komputer?',
                        'jawab' => 'Silakan cek ketersediaan slot ruangan pada menu Peminjaman Ruangan. Jika jadwal kosong, ajukan permohonan reservasi melalui akun Anda paling lambat 3 hari kerja sebelum kegiatan dilaksanakan untuk keperluan persetujuan Kalab atau Tata Usaha.'
                    ],
                    [
                        'tanya' => 'Kapan jam operasional pelayanan administrasi luring dan daring di fakultas?',
                        'jawab' => 'Pelayanan administrasi Tata Usaha beroperasi pada hari Senin hingga Jumat pukul 08.00 - 16.00 WITA. Pengajuan daring melalui sistem tetap dapat dibuat kapan saja 24/7 dan akan diverifikasi pada jam kerja efektif.'
                    ],
                ];
            @endphp

            @foreach($faqs as $fIdx => $faq)
                <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden shadow-2xs transition-all">
                    <button 
                        type="button" 
                        @click="buka = (buka === {{ $fIdx }} ? null : {{ $fIdx }})"
                        class="w-full min-h-[50px] px-5 py-4 text-left flex items-center justify-between gap-4 font-semibold text-xs sm:text-sm text-[#191919] hover:text-[#BB080B] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>{{ $faq['tanya'] }}</span>
                        <svg 
                            class="w-4 h-4 shrink-0 transition-transform duration-200" 
                            :class="buka === {{ $fIdx }} ? 'rotate-180 text-[#BB080B]' : 'text-[#66625C]'"
                            fill="none" 
                            stroke="currentColor" 
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div 
                        x-show="buka === {{ $fIdx }}" 
                        x-cloak
                        class="px-5 pb-5 pt-1 text-xs text-[#403E3B] leading-relaxed border-t border-[#C9C5BE]/40"
                    >
                        {{ $faq['jawab'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- 7. AJAKAN AKHIR (REGISTER CTA CARD) -->
    <section class="py-14 sm:py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl bg-[#191919] text-white p-7 sm:p-10 lg:p-12 shadow-sm border border-[#191919]">
            <!-- Garis Aksen Arsitektural Presisi -->
            <div class="absolute top-0 right-0 w-48 h-full pointer-events-none opacity-10">
                <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <line x1="0" y1="0" x2="100" y2="100" stroke="#BB080B" stroke-width="4"/>
                    <line x1="30" y1="0" x2="100" y2="70" stroke="#BB080B" stroke-width="2"/>
                </svg>
            </div>

            <div class="relative z-10 max-w-2xl space-y-4">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-white border border-white/10 inline-block">
                    Akses Khusus Sivitas Akademika
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight">
                    Siap Memulai Administrasi Tanpa Kertas?
                </h2>
                <p class="text-xs sm:text-sm lg:text-base text-[#C9C5BE] leading-relaxed">
                    Daftarkan akun Anda menggunakan surel kampus resmi (@uts.ac.id) untuk langsung mengakses seluruh layanan persuratan, peminjaman laboratorium, dan penerbitan berkas resmi.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-3">
                    <a 
                        href="{{ route('register') }}" 
                        class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 focus-visible:ring-offset-[#191919] shadow-xs"
                    >
                        <span>Daftar Akun Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                    <a 
                        href="{{ route('kontak') }}" 
                        class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-3 text-sm font-medium rounded-xl border border-[#C9C5BE]/30 bg-white/5 text-white hover:bg-white/10 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <span>Butuh Bantuan Tata Usaha?</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        @vite([
            'resources/js/home/pimpinan-motion.js',
            'resources/js/home/orbit-fakultas.js',
        ])
    @endpush
</x-layouts.publik>
