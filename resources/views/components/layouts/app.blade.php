<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full bg-[#F0EDE8]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $pageTitle = html_entity_decode((string) ($title ?? $judul ?? 'Dasbor Administrasi'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageTitle = preg_replace('/\s*[-|]\s*(FRS UTS|Administrasi FRS UTS)$/i', '', $pageTitle);
        $finalTitle = trim($pageTitle) . ' | Administrasi FRS UTS';
        $metaDeskripsi = 'Portal Layanan Administrasi Terpadu Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa.';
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

    <!-- Scripts & Styles via Vite (Tailwind CSS v4 & Alpine.js) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    @include('layouts.partials.sidebar-nav-script')
    @include('layouts.partials.page-scroll-script')
</head>
<body 
    x-data="{ 
        sidebarTerbuka: false, 
        sidebarCiut: false,
        sidebarSubmenu: window.FrsSidebarNav ? window.FrsSidebarNav.getSubmenus() : {},
        waktuWita: '{{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, DD/MM/Y · HH.mm [WITA]') }}',
        isSubmenuTerbuka(kunci, defaultBuka) {
            if (Object.prototype.hasOwnProperty.call(this.sidebarSubmenu, kunci)) {
                return Boolean(this.sidebarSubmenu[kunci]);
            }
            return Boolean(defaultBuka);
        },
        toggleSubmenu(kunci, defaultBuka) {
            const sekarang = this.isSubmenuTerbuka(kunci, defaultBuka);
            this.sidebarSubmenu = { ...this.sidebarSubmenu, [kunci]: !sekarang };
            window.FrsSidebarNav?.setSubmenus(this.sidebarSubmenu);
        }
    }" 
    x-init="
        $watch('sidebarTerbuka', (buka) => {
            if (buka) {
                $nextTick(() => {
                    window.FrsSidebarNav?.restoreMobile();
                });
            } else {
                window.FrsSidebarNav?.markMobileClosed();
            }
        });
    "
    @keydown.escape.window="sidebarTerbuka = false"
    @resize.window="if (window.innerWidth >= 1024) sidebarTerbuka = false"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', sidebarTerbuka)"
    :class="{ 'overflow-hidden lg:overflow-auto': sidebarTerbuka }"
    class="min-h-screen bg-[#F0EDE8] text-[#191919] font-sans antialiased selection:bg-[#BB080B] selection:text-white flex overflow-x-clip"
>
    <!-- Komponen Global Toast & Pemantau Keamanan Sesi -->
    <x-toast />
    <x-modal-batas-sesi />

    <!-- 1. SIDEBAR DESKTOP (Layar Lebar >= 1024px, Fixed ke Viewport) -->
    <div 
        class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-40 lg:flex lg:flex-col h-dvh transition-[width] duration-200"
        :class="sidebarCiut ? 'lg:w-20' : 'lg:w-64'"
    >
        @include('layouts.partials.sidebar', ['isMobileDrawer' => false])
    </div>

    <!-- 2. SIDEBAR DRAWER MOBILE (Layar Kecil < 1024px) -->
    <!-- Latar Belakang Gelap Backdrop -->
    <div 
        x-show="sidebarTerbuka" 
        x-transition:enter="transition-opacity ease-linear duration-200" 
        x-transition:enter-start="opacity-0" 
        x-transition:enter-end="opacity-100" 
        x-transition:leave="transition-opacity ease-linear duration-150" 
        x-transition:leave-start="opacity-100" 
        x-transition:leave-end="opacity-0" 
        @click="sidebarTerbuka = false" 
        x-cloak
        class="fixed inset-0 z-40 bg-black/60 backdrop-blur-xs lg:hidden"
    ></div>

    <!-- Panel Drawer Meluncur dari Kiri -->
    <div 
        x-show="sidebarTerbuka" 
        x-transition:enter="transition ease-out duration-200" 
        x-transition:enter-start="-translate-x-full" 
        x-transition:enter-end="translate-x-0" 
        x-transition:leave="transition ease-in duration-150" 
        x-transition:leave-start="translate-x-0" 
        x-transition:leave-end="-translate-x-full" 
        x-cloak
        class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] h-dvh bg-[#191919] text-white shadow-2xl flex flex-col lg:hidden"
    >
        @include('layouts.partials.sidebar', ['isMobileDrawer' => true])
    </div>

    <!-- 3. AREA KONTEN UTAMA DAN TOPBAR -->
    <div 
        class="flex-1 flex flex-col min-w-0 min-h-screen transition-[padding] duration-200"
        :class="sidebarCiut ? 'lg:pl-20' : 'lg:pl-64'"
    >
        <!-- TOPBAR HEADER (Selalu Fixed di Atas pada Mobile, Split Layar, & Desktop) -->
        <header
            class="fixed top-0 inset-x-0 z-30 h-[69px] bg-[#F0EDE8]/95 backdrop-blur-md border-b border-[#C9C5BE] px-4 sm:px-6 flex items-center transition-[left,background-color] duration-200"
            :class="sidebarCiut ? 'lg:left-20' : 'lg:left-64'"
        >
            <div class="w-full flex items-center justify-between gap-3 max-w-7xl mx-auto">
                <!-- Sisi Kiri: Tombol Menu Hamburger & Breadcrumb -->
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Tombol Hamburger (Mobile) -->
                    <button 
                        type="button" 
                        @click="sidebarTerbuka = true" 
                        class="lg:hidden min-h-[44px] min-w-[44px] p-2.5 rounded-xl text-neutral-700 hover:text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] flex items-center justify-center"
                        aria-label="Buka Menu Navigasi"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>

                    <!-- Breadcrumb Navigasi -->
                    <div class="truncate">
                        @if(isset($breadcrumb))
                            {{ $breadcrumb }}
                        @elseif(isset($breadcrumbs) && is_array($breadcrumbs))
                            <x-breadcrumb :items="$breadcrumbs" />
                        @else
                            <x-breadcrumb :items="[['label' => 'Dasbor', 'url' => route('dasbor')]]" />
                        @endif
                    </div>
                </div>

                <!-- Sisi Kanan: Jam WITA, Chip Tampilan, Notifikasi, Pengalih Peran, Akun -->
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <!-- Jam & Tanggal WITA Resmi -->
                    <div class="hidden xl:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-[#C9C5BE] text-xs font-medium text-neutral-700 shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-neutral-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="waktuWita">{{ \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, DD/MM/Y · HH.mm [WITA]') }}</span>
                    </div>

                    <!-- Chip Tampilan Khusus (Bila Sedang Menyaring Peran/Jabatan) -->
                    @if($tampilanChip = \App\Support\MenuHelper::tampilanAktif())
                        <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#BB080B]/10 text-[#BB080B] border border-[#BB080B]/25">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#BB080B]"></span>
                            <span>Tampilan: {{ $tampilanChip }}</span>
                        </div>
                    @endif

                    <!-- Lonceng Notifikasi Interaktif -->
                    <x-lonceng-notifikasi />

                    <!-- Pengalih Peran (Hanya Tampil Bila Akun Memiliki >1 Peran / Jabatan) -->
                    @if(\App\Support\MenuHelper::punyaMultiPeran())
                        <x-pengalih-peran />
                    @endif

                    <!-- Menu Akun Pengguna (Profil & Keluar) -->
                    @php
                        $user = auth()->user();
                        $namaUser = $user ? $user->nama : 'Tamu Administrator';
                        $emailUser = $user ? ($user->email ?: ($user->profilMahasiswa ? 'NIM ' . $user->profilMahasiswa->nim : '-')) : 'superadmin@frs.test';
                        $peranNama = \App\Support\MenuHelper::namaPeranAktif();
                        $inisial = collect(explode(' ', $namaUser))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                    @endphp

                    <div 
                        x-data="{ bukaAkun: false }" 
                        @click.outside="bukaAkun = false" 
                        @keydown.escape.window="bukaAkun = false"
                        class="relative"
                    >
                        <button
                            type="button"
                            @click="bukaAkun = !bukaAkun"
                            class="min-h-[44px] flex items-center gap-2 p-1.5 pl-2.5 pr-3 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] transition-all text-left shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            aria-haspopup="true"
                            :aria-expanded="bukaAkun"
                        >
                            <div class="w-7 h-7 rounded-lg bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                                {{ $inisial ?: 'FRS' }}
                            </div>
                            <span class="hidden md:block text-xs font-semibold text-[#191919] max-w-[110px] truncate leading-tight">
                                {{ $namaUser }}
                            </span>
                            <svg class="w-3.5 h-3.5 text-neutral-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <!-- Panel Dropdown Akun -->
                        <div
                            x-show="bukaAkun"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                            x-cloak
                            class="absolute right-0 z-50 mt-2 w-56 rounded-2xl bg-white border border-[#C9C5BE] shadow-xl overflow-hidden divide-y divide-[#C9C5BE]/60"
                        >
                            <div class="px-4 py-3 bg-[#E8E5DF]/50">
                                <p class="text-xs font-bold text-[#191919] truncate">{{ $namaUser }}</p>
                                <p class="text-[11px] text-neutral-500 truncate mt-0.5">{{ $emailUser }}</p>
                                <span class="inline-block mt-1.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#BB080B]/10 text-[#BB080B]">
                                    {{ $peranNama }}
                                </span>
                            </div>

                            <div class="p-1.5">
                                <a 
                                    href="{{ route('profil') }}" 
                                    class="min-h-[44px] flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    <span>Profil Saya</span>
                                </a>
                                <a 
                                    href="{{ route('notifikasi') }}" 
                                    class="min-h-[44px] flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                    <span>Pemberitahuan</span>
                                </a>
                            </div>

                            <div class="p-1.5">
                                <form method="POST" action="{{ route('logout') }}" data-reset-sidebar-nav="true" class="m-0">
                                    @csrf
                                    <button 
                                        type="submit" 
                                        class="min-h-[44px] w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#BB080B] hover:bg-[#FDE8E8] transition-colors text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Penyangga Tinggi Topbar Fixed -->
        <div class="h-[69px] shrink-0" aria-hidden="true"></div>

        <!-- KONTEN UTAMA HALAMAN -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
            {{ $slot ?? '' }}
            @yield('content')
        </main>

        <!-- FOOTER KECIL DASBOR -->
        <footer class="mt-auto py-5 px-4 sm:px-6 text-center text-xs text-neutral-500 border-t border-[#C9C5BE]/80 bg-[#F0EDE8]">
            <p class="font-medium text-[#191919]">
                &copy; {{ date('Y') }} Sistem Administrasi Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa
            </p>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
