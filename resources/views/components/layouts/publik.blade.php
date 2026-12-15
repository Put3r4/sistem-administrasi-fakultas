<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $pageTitle = html_entity_decode((string) ($title ?? $judul ?? 'Satu Pintu Layanan Administrasi'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageTitle = preg_replace('/\s*[-|]\s*(FRS UTS|Administrasi FRS UTS)$/i', '', $pageTitle);
        $finalTitle = trim($pageTitle) . ' | Administrasi FRS UTS';
        $metaDeskripsi = 'Sistem Informasi Administrasi Terpadu Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa (UTS). Pengajuan surat, tugas akhir, yudisium, dan verifikasi dokumen resmi ber-QR Code.';
    @endphp

    <title>{{ $finalTitle }}</title>
    <meta name="description" content="{{ $metaDeskripsi }}">
    <meta name="theme-color" content="#BB080B">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Open Graph Dasar -->
    <meta property="og:title" content="{{ $finalTitle }}">
    <meta property="og:description" content="{{ $metaDeskripsi }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Administrasi FRS UTS">
    <meta property="og:locale" content="id_ID">

    <!-- Fonts & Scripts via Vite (Di-host lokal tanpa CDN eksternal) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    @include('layouts.partials.page-scroll-script')
</head>
<body 
    x-data="{
        digulir: false,
        menuBuka: false,
        apakahBeranda: {{ request()->routeIs('beranda') ? 'true' : 'false' }}
    }"
    @scroll.window="digulir = window.pageYOffset > 20"
    @keydown.escape.window="menuBuka = false"
    @resize.window="if (window.innerWidth >= 1280) menuBuka = false"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', menuBuka)"
    :class="{ 'overflow-hidden xl:overflow-auto': menuBuka }"
    class="min-h-screen bg-[#F0EDE8] text-[#191919] font-sans antialiased selection:bg-[#BB080B] selection:text-white flex flex-col overflow-x-clip"
>
    <!-- Komponen Global Toast & Pemantau Keamanan Sesi (Aktif saat Login) -->
    <x-toast />
    <x-modal-batas-sesi />

    @php
        $navPublik = config('menu.publik', [
            ['label' => 'Beranda', 'route' => 'beranda', 'active_pattern' => 'beranda'],
            ['label' => 'Tentang', 'route' => 'tentang', 'active_pattern' => 'tentang*'],
            ['label' => 'Layanan', 'route' => 'layanan', 'active_pattern' => 'layanan*'],
            ['label' => 'Kalender', 'route' => 'kalender-akademik', 'active_pattern' => 'kalender-akademik*'],
            ['label' => 'Pinjam Ruangan', 'route' => 'peminjaman-ruangan', 'active_pattern' => 'peminjaman-ruangan*'],
            ['label' => 'Kontak', 'route' => 'kontak', 'active_pattern' => 'kontak*'],
            ['label' => 'Verifikasi Dokumen', 'label_ringkas' => 'Verifikasi', 'route' => 'verifikasi', 'active_pattern' => 'verifikasi*'],
        ]);
    @endphp

    <!-- NAVBAR (Selalu Tetap / Fixed di Atas pada Desktop, Split Layar, maupun Mobile) -->
    <header 
        class="fixed top-0 inset-x-0 z-40 w-full transition-all duration-200 bg-[#F0EDE8]/95 backdrop-blur-md border-b border-[#C9C5BE] shadow-xs"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 xl:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20 gap-2 xl:gap-3">
                <!-- Identitas Institusi / Logo (Rapi & Proporsional) -->
                <a href="{{ route('beranda') }}" class="group flex items-center gap-2 sm:gap-2.5 xl:gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 rounded-xl p-1 transition-all min-w-0 xl:shrink-0">
                    <img src="{{ asset('images/logo.jpg') }}" alt="Logo FRS UTS" class="w-9 h-9 sm:w-10 sm:h-10 object-contain rounded-xl shrink-0">
                    <div class="flex flex-col min-w-0 leading-tight">
                        <span class="text-[10px] sm:text-[11px] font-semibold tracking-wider uppercase text-[#BB080B] truncate">Universitas Teknologi Sumbawa</span>
                        <span class="text-xs sm:text-sm font-bold text-[#191919] tracking-tight group-hover:text-[#BB080B] transition-colors truncate">Fakultas Rekayasa Sistem</span>
                    </div>
                </a>

                <!-- Navigasi Desktop (Tab Menu Rapi Align Tengah Satu Baris >= 1280px) -->
                <nav class="hidden xl:flex flex-1 items-center justify-center min-w-0 mx-2 py-1" aria-label="Navigasi Utama">
                    <div class="flex items-center justify-center gap-1 whitespace-nowrap">
                        @foreach($navPublik as $item)
                            @php
                                $aktif = request()->routeIs($item['active_pattern'] ?? $item['route']);
                            @endphp
                            <a 
                                href="{{ route($item['route']) }}" 
                                class="relative h-10 inline-flex items-center px-2.5 text-[13px] font-medium transition-all duration-150 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shrink-0 {{ $aktif ? 'text-[#BB080B] font-semibold bg-[#BB080B]/8' : 'text-[#403E3B] hover:text-[#BB080B] hover:bg-black/[0.04]' }}"
                            >
                                {{ $item['label'] }}
                                @if($aktif)
                                    <span class="absolute bottom-0 inset-x-2.5 h-0.5 bg-[#BB080B] rounded-full"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </nav>

                <!-- Tombol Aksi Pengguna (Desktop - Satu Baris & Bebas Tumpang Tindih) -->
                <div class="hidden xl:flex items-center gap-2 shrink-0">
                    @auth
                        @php
                            $peranRingkasPublik = \App\Support\MenuHelper::namaPeranRingkas();
                        @endphp
                        <!-- Bila Pengguna Sudah Masuk -->
                        <div x-data="{ buka: false }" class="relative" @click.outside="buka = false">
                            <button
                                type="button"
                                @click="buka = !buka"
                                class="h-10 inline-flex items-center gap-1.5 px-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:border-[#BB080B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] whitespace-nowrap"
                                title="{{ auth()->user()->nama ?? auth()->user()->name ?? 'Pengguna' }}"
                            >
                                <span class="w-6 h-6 rounded-lg bg-[#BB080B]/10 text-[#BB080B] font-bold text-[11px] flex items-center justify-center uppercase shrink-0">
                                    {{ mb_substr(auth()->user()->nama ?? auth()->user()->name ?? 'U', 0, 1) }}
                                </span>
                                <span>{{ $peranRingkasPublik }}</span>
                                <svg class="w-3.5 h-3.5 text-[#66625C] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div 
                                x-show="buka" 
                                x-transition
                                x-cloak
                                class="absolute right-0 mt-2 w-56 rounded-xl bg-white border border-[#C9C5BE] shadow-xl p-2 z-50 text-sm"
                            >
                                <div class="px-3 py-2 border-b border-[#C9C5BE]/50">
                                    <p class="font-semibold text-[#191919] truncate">{{ auth()->user()->nama ?? auth()->user()->name }}</p>
                                    <p class="text-xs text-[#66625C] truncate">{{ auth()->user()->email ?: (auth()->user()->profilMahasiswa ? 'NIM ' . auth()->user()->profilMahasiswa->nim : '-') }}</p>
                                </div>
                                <a href="{{ route('dasbor') }}" class="min-h-[40px] flex items-center gap-2 px-3 py-2 mt-1 rounded-lg hover:bg-[#E8E5DF] text-[#191919] font-medium">
                                    <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                    Dasbor
                                </a>
                                <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-[#C9C5BE]/50 pt-1">
                                    @csrf
                                    <button type="submit" class="w-full text-left min-h-[40px] flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-[#FDE8E8] text-[#BB080B] font-medium">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        Keluar Akun
                                    </button>
                                </form>
                            </div>
                        </div>

                        <a 
                            href="{{ route('dasbor') }}" 
                            class="h-10 inline-flex items-center gap-1.5 px-3 text-xs font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 shadow-xs whitespace-nowrap"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            Dasbor
                        </a>
                    @else
                        <!-- Bila Pengguna Belum Masuk (Tamu) - Rata Sama Tinggi & Satu Baris -->
                        <div class="flex items-center gap-2 shrink-0">
                            <a 
                                href="{{ route('login') }}" 
                                class="h-10 inline-flex items-center justify-center px-4 text-sm font-semibold rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] hover:border-[#403E3B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] whitespace-nowrap"
                            >
                                Masuk
                            </a>
                            <a 
                                href="{{ route('register') }}" 
                                class="h-10 inline-flex items-center justify-center px-4 text-sm font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] border border-[#BB080B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 shadow-xs whitespace-nowrap"
                            >
                                Register
                            </a>
                        </div>
                    @endauth
                </div>

                <!-- Tombol Hamburger Mobile & Split Layar (< 1280px, Min 44px Touch Target) -->
                <div class="flex items-center shrink-0 xl:hidden">
                    <button 
                        type="button" 
                        @click="menuBuka = true"
                        class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        aria-label="Buka menu navigasi utama"
                        :aria-expanded="menuBuka"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Penyangga Tinggi Navbar Fixed agar Konten Tidak Tertutup Header -->
    <div class="h-16 sm:h-20 shrink-0" aria-hidden="true"></div>

    <!-- DRAWER NAVIGASI MOBILE & SPLIT LAYAR (Di Luar Header agar Bebas dari Containing Block backdrop-blur) -->
    <div 
        x-show="menuBuka" 
        x-cloak
        class="fixed inset-0 z-50 xl:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Menu Navigasi Utama"
    >
        <!-- Latar Belakang Redup (Backdrop) -->
        <div 
            x-show="menuBuka"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-[#191919]/60 backdrop-blur-xs"
            @click="menuBuka = false"
        ></div>

        <!-- Kontainer Panel Drawer Setinggi Viewport Penuh -->
        <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-6">
            <div 
                x-show="menuBuka"
                x-transition:enter="transform transition ease-in-out duration-250"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in-out duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="pointer-events-auto w-80 sm:w-96 max-w-full h-dvh bg-white border-l-2 border-[#191919] shadow-[0_0_50px_rgba(0,0,0,0.35)] flex flex-col"
                @click.stop
            >
                <!-- Header Drawer -->
                <div class="flex items-center justify-between px-5 py-4 border-b border-[#C9C5BE] bg-[#E8E5DF]/60 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/logo.jpg') }}" alt="Logo FRS UTS" class="w-8 h-8 object-contain rounded-lg shrink-0">
                        <div class="flex flex-col min-w-0">
                            <span class="text-xs font-bold text-[#191919] truncate">Menu Navigasi</span>
                            <span class="text-[11px] text-[#66625C] truncate">Administrasi FRS UTS</span>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        @click="menuBuka = false"
                        class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-xl border border-[#C9C5BE] bg-white text-[#66625C] hover:text-[#191919] hover:bg-[#E8E5DF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shrink-0"
                        aria-label="Tutup menu navigasi"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Daftar Tautan Navigasi (Scrollable Penuh, Tidak Terpotong/Terkompres) -->
                <nav class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 py-4 space-y-1.5 custom-scrollbar" aria-label="Navigasi Mobile">
                    @foreach($navPublik as $item)
                        @php
                            $aktif = request()->routeIs($item['active_pattern'] ?? $item['route']);
                        @endphp
                        <a 
                            href="{{ route($item['route']) }}" 
                            @click="menuBuka = false"
                            class="min-h-[44px] flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium border transition-colors {{ $aktif ? 'bg-[#FDE8E8] text-[#BB080B] font-semibold border-[#BB080B]/30 border-l-4 border-l-[#BB080B]' : 'bg-white text-[#191919] border-[#E2DFD9] hover:bg-[#E8E5DF] hover:border-[#C9C5BE]' }}"
                        >
                            <span>{{ $item['label'] }}</span>
                            @if($aktif)
                                <span class="w-2 h-2 rounded-full bg-[#BB080B] shrink-0"></span>
                            @endif
                        </a>
                    @endforeach

                    <div class="pt-4 mt-4 border-t border-[#C9C5BE]">
                        <div class="p-3.5 bg-[#E8E5DF]/60 border border-[#C9C5BE] rounded-xl text-xs space-y-1 text-[#403E3B]">
                            <p class="font-semibold text-[#191919]">Bantuan Pelayanan</p>
                            <p>Senin - Jumat · 08.00 - 16.00 WITA</p>
                            <p class="text-[#BB080B] font-semibold">+62 813-5384-0363 (WA)</p>
                        </div>
                    </div>
                </nav>

                <!-- Bagian Bawah Drawer (Auth Actions) -->
                <div class="p-4 border-t border-[#C9C5BE] bg-[#F0EDE8] shrink-0">
                    @auth
                        <div class="flex flex-col gap-2">
                            <a 
                                href="{{ route('dasbor') }}" 
                                class="w-full min-h-[44px] flex items-center justify-center gap-2 py-2.5 px-3 text-sm font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all shadow-xs"
                            >
                                Dasbor ({{ \App\Support\MenuHelper::namaPeranRingkas() }})
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full min-h-[40px] flex items-center justify-center gap-2 py-2 px-3 text-xs font-semibold rounded-xl border border-[#C9C5BE] bg-white text-[#BB080B] hover:bg-[#FDE8E8] transition-all"
                                >
                                    Keluar Akun
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2">
                            <a 
                                href="{{ route('login') }}" 
                                class="min-h-[44px] flex items-center justify-center py-2.5 text-sm font-medium rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-all"
                            >
                                Masuk
                            </a>
                            <a 
                                href="{{ route('register') }}" 
                                class="min-h-[44px] flex items-center justify-center py-2.5 text-sm font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] transition-all shadow-xs"
                            >
                                Register
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    <!-- KONTEN UTAMA HALAMAN -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- FOOTER RESMI FAKULTAS (Latar Carbon Black #191919) -->
    <footer class="bg-[#191919] text-[#F0EDE8] border-t border-[#C9C5BE]/20 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
                <!-- Kolom 1: Profil FRS -->
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#BB080B] flex items-center justify-center text-white font-bold text-sm shrink-0">
                            FRS
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-white leading-tight">Fakultas Rekayasa Sistem</h3>
                            <p class="text-xs text-[#C9C5BE]">Universitas Teknologi Sumbawa</p>
                        </div>
                    </div>
                    <p class="text-xs text-[#C9C5BE] leading-relaxed">
                        Satu pintu pelayanan terintegrasi untuk mahasiswa, dosen, dan staf. Menghadirkan efisiensi administrasi akademik dengan validasi keaslian dokumen ber-QR Code.
                    </p>
                    <div class="pt-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-white/10 text-[#F0EDE8] border border-white/10">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            Sistem Operasional Aktif · WITA (GMT+8)
                        </span>
                    </div>
                </div>

                <!-- Kolom 2: Tautan Halaman -->
                <div class="space-y-3">
                    <h4 class="text-sm font-semibold text-white tracking-wider uppercase">Menu Navigasi</h4>
                    <ul class="space-y-2 text-xs text-[#C9C5BE]">
                        <li><a href="{{ route('beranda') }}" class="hover:text-white transition-colors">Beranda Utama</a></li>
                        <li><a href="{{ route('tentang') }}" class="hover:text-white transition-colors">Visi, Misi & Struktur Organisasi</a></li>
                        <li><a href="{{ route('layanan') }}" class="hover:text-white transition-colors">Katalog 13 Layanan Terpadu</a></li>
                        <li><a href="{{ route('kalender-akademik') }}" class="hover:text-white transition-colors">Kalender Akademik Semester Genap</a></li>
                        <li><a href="{{ route('peminjaman-ruangan') }}" class="hover:text-white transition-colors">Jadwal Peminjaman Ruangan & Lab</a></li>
                        <li><a href="{{ route('verifikasi') }}" class="hover:text-white transition-colors">Verifikasi QR Code Dokumen Resmi</a></li>
                    </ul>
                </div>

                <!-- Kolom 3: Kontak & Pelayanan -->
                <div class="space-y-3">
                    <h4 class="text-sm font-semibold text-white tracking-wider uppercase">Kontak & Layanan</h4>
                    <div class="space-y-2.5 text-xs text-[#C9C5BE]">
                        @if(setting('kontak_alamat'))
                            <p class="leading-relaxed">
                                <span class="font-medium text-white block">Alamat Kampus:</span>
                                {{ setting('kontak_alamat') }}
                            </p>
                        @endif
                        @if(pengaturan()->whatsappUrl())
                            <p>
                                <span class="font-medium text-white block">WhatsApp Resmi Tata Usaha:</span>
                                <a href="{{ pengaturan()->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="text-emerald-400 hover:underline">
                                    {{ pengaturan()->whatsappLabel() }}
                                </a>
                            </p>
                        @endif
                        <p>
                            <span class="font-medium text-white block">Surel Fakultas:</span>
                            <a href="mailto:{{ setting('kontak_email_tu', 'frs@uts.ac.id') }}" class="text-white hover:underline">
                                {{ setting('kontak_email_tu', 'frs@uts.ac.id') }}
                            </a>
                        </p>
                        @if(setting('bantuan_jam_layanan'))
                            <p>
                                <span class="font-medium text-white block">Jam Kerja:</span>
                                {{ setting('bantuan_jam_layanan') }}
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Kolom 4: Media Sosial Resmi -->
                <div class="space-y-4">
                    <h4 class="text-sm font-semibold text-white tracking-wider uppercase">Media Sosial Resmi</h4>
                    <p class="text-xs text-[#C9C5BE] leading-relaxed">
                        Kanal informasi resmi seputar kegiatan sivitas akademika, inovasi teknologi, dan warta kegiatan Fakultas Rekayasa Sistem UTS.
                    </p>

                    <div class="pt-2 border-t border-white/10">
                        <span class="text-xs font-medium text-white block mb-2">Ikuti Kami:</span>
                        <div class="flex items-center gap-2.5">
                            <a href="https://www.instagram.com/info.rekayasasistem/" target="_blank" rel="noopener noreferrer" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg bg-white/10 hover:bg-[#BB080B] text-white transition-colors" aria-label="Instagram FRS UTS">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                            </a>
                            <a href="https://web.facebook.com/info.rekayasasistem/" target="_blank" rel="noopener noreferrer" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg bg-white/10 hover:bg-[#BB080B] text-white transition-colors" aria-label="Facebook FRS UTS">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z"/></svg>
                            </a>
                            <a href="http://www.youtube.com/@fakultasrekayasasistem-uts8078" target="_blank" rel="noopener noreferrer" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg bg-white/10 hover:bg-[#BB080B] text-white transition-colors" aria-label="YouTube FRS UTS">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagian Bawah Footer (Hak Cipta Tunggal Bersih) -->
            <div class="mt-12 pt-8 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#C9C5BE]">
                <p>&copy; {{ date('Y') }} {{ setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem') }}, {{ setting('instansi_nama_universitas', 'Universitas Teknologi Sumbawa') }}. Seluruh hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
